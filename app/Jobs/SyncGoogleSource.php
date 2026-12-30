<?php

namespace App\Jobs;

use App\Models\GoogleSource;
use App\Services\Google;
use App\Services\GoogleException;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Two kinds of run. The recent one reads the last days again, because Google still corrects them, plus anything a
 * failed sync missed. The history one goes back a month at a time, so other jobs get their turn in between.
 */
class SyncGoogleSource implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    /** Enough to compare with the same month last year. */
    public const HISTORY_MONTHS = 14;

    /** Google Ads adds a conversion to the day of the click, often weeks later. */
    private const RECENT_DAYS = ['search_console' => 10, 'analytics' => 10, 'google_ads' => 35];

    private const STEP_DAYS = 28;

    public int $timeout = 600;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    public function __construct(public int $sourceId, public bool $history = false) {}

    public function uniqueId(): string
    {
        return $this->sourceId.($this->history ? '-history' : '-recent');
    }

    public function handle(Google $google): void
    {
        $source = GoogleSource::active()->find($this->sourceId);
        if (! $source) {
            return;
        }
        try {
            $this->history ? $this->back($google, $source) : $this->recent($google, $source);
        } catch (GoogleException $e) {
            $source->update(['error' => $e->getMessage()]);

            return;
        }
        if ($source->data_from > self::oldest()) {
            self::dispatch($source->id, true);
        }
    }

    public function failed(?\Throwable $e): void
    {
        GoogleSource::whereKey($this->sourceId)->update(['error' => 'The sync stopped unexpectedly. It is tried again tomorrow.']);
    }

    private static function oldest(): string
    {
        return today()->subMonthsNoOverflow(self::HISTORY_MONTHS)->startOfMonth()->toDateString();
    }

    private function recent(Google $google, GoogleSource $source): void
    {
        $to = Carbon::now($source->timezone)->subDay()->toDateString();
        $from = Carbon::parse($to)->subDays($source->data_to ? self::RECENT_DAYS[$source->service] - 1 : self::STEP_DAYS - 1)->toDateString();
        if ($source->data_to) {
            $from = min($from, $source->data_to);
        }
        for ($start = $from; $start <= $to; $start = $end->addDay()->toDateString()) {
            $end = Carbon::parse($start)->addDays(self::STEP_DAYS - 1)->min(Carbon::parse($to));
            $rows = $this->store($google, $source, $start, $end->toDateString());
            // Search Console publishes final figures two or three days late, so its last day is the last one it returned.
            $last = $source->service !== 'search_console' ? $end->toDateString() : (collect($rows['total'])->max('date') ?? $source->data_to);
            $source->update(['data_from' => min($source->data_from ?? $start, $start), 'data_to' => max($source->data_to, $last)]);
        }
        $source->update(['synced_at' => now(), 'error' => null]);
    }

    private function back(Google $google, GoogleSource $source): void
    {
        if (! $source->data_from || $source->data_from <= self::oldest()) {
            return;
        }
        $to = Carbon::parse($source->data_from)->subDay();
        $from = max($to->copy()->subDays(self::STEP_DAYS - 1)->toDateString(), self::oldest());
        $this->store($google, $source, $from, $to->toDateString());
        $source->update(['data_from' => $from]);
    }

    private function store(Google $google, GoogleSource $source, string $from, string $to): array
    {
        $reports = $google->daily($source, $from, $to);
        DB::transaction(function () use ($reports, $source, $from, $to) {
            foreach ($reports as $report => $rows) {
                DB::table('google_daily')->where('source_id', $source->id)->where('report', $report)->whereBetween('date', [$from, $to])->delete();
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('google_daily')->insert(array_map(fn ($row) => ['source_id' => $source->id, 'report' => $report, 'label' => mb_substr($row['label'], 0, 1000)] + $row, $chunk));
                }
            }
        });

        return $reports;
    }
}
