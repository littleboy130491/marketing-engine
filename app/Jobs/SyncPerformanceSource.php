<?php

namespace App\Jobs;

use App\Models\PerformanceSource;
use App\Services\Google;
use App\Services\Meta;
use App\Services\SourceException;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Two kinds of run. The recent one reads the last days again, because the figures are still corrected, plus anything a
 * failed sync missed. The history one goes back a month at a time, so other jobs get their turn in between.
 */
class SyncPerformanceSource implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    /** Enough to compare with the same month last year. */
    public const HISTORY_MONTHS = 14;

    /** Ads count a conversion on the day of the click or view, often weeks later. Instagram costs a request a day. */
    private const RECENT_DAYS = ['search_console' => 10, 'analytics' => 10, 'google_ads' => 35, 'meta_ads' => 35, 'instagram' => 5, 'facebook' => 10];

    /** Older posts hardly change any more. */
    private const POST_DAYS = 60;

    private const STEP_DAYS = 28;

    public int $timeout = 600;

    public int $tries = 1;

    public int $uniqueFor = 3600;

    public function __construct(public int $sourceId, public bool $history = false) {}

    public function uniqueId(): string
    {
        return $this->sourceId.($this->history ? '-history' : '-recent');
    }

    public function handle(): void
    {
        $source = PerformanceSource::active()->find($this->sourceId);
        if (! $source) {
            return;
        }
        $client = PerformanceSource::client($source->provider());
        try {
            $this->history ? $this->back($client, $source) : $this->recent($client, $source);
        } catch (SourceException $e) {
            $source->update(['error' => $e->getMessage()]);

            return;
        }
        if ($source->data_from > self::oldest()) {
            self::dispatch($source->id, true);
        }
    }

    public function failed(?\Throwable $e): void
    {
        PerformanceSource::whereKey($this->sourceId)->update(['error' => 'The sync stopped unexpectedly. It is tried again tomorrow.']);
    }

    private static function oldest(): string
    {
        return today()->subMonthsNoOverflow(self::HISTORY_MONTHS)->startOfMonth()->toDateString();
    }

    private function recent(Google|Meta $client, PerformanceSource $source): void
    {
        $to = Carbon::now($source->timezone)->subDay()->toDateString();
        $from = Carbon::parse($to)->subDays($source->data_to ? self::RECENT_DAYS[$source->service] - 1 : self::STEP_DAYS - 1)->toDateString();
        if ($source->data_to) {
            $from = min($from, $source->data_to);
        }
        for ($start = $from; $start <= $to; $start = $end->addDay()->toDateString()) {
            $end = Carbon::parse($start)->addDays(self::STEP_DAYS - 1)->min(Carbon::parse($to));
            $rows = $this->store($client, $source, $start, $end->toDateString());
            // Search Console publishes final figures two or three days late, so its last day is the last one it returned.
            $last = $source->service !== 'search_console' ? $end->toDateString() : (collect($rows['total'])->max('date') ?? $source->data_to);
            $source->update(['data_from' => min($source->data_from ?? $start, $start), 'data_to' => max($source->data_to, $last)]);
        }
        if ($client instanceof Meta && $source->social()) {
            $this->posts($client, $source);
        }
        $source->update(['synced_at' => now(), 'error' => null]);
    }

    /** New posts, and again those that still gain. What a used-up limit leaves out is new to the next run. */
    private function posts(Meta $client, PerformanceSource $source): void
    {
        $known = $source->posts()->where('published_at', '<', today()->subDays(self::POST_DAYS))->pluck('external_id')->flip();
        foreach ($client->posts($source, self::oldest(), fn (string $id) => $known->has($id)) as $post) {
            $source->posts()->updateOrCreate(['external_id' => $post['external_id']], $post);
        }
    }

    private function back(Google|Meta $client, PerformanceSource $source): void
    {
        if (! $source->data_from || $source->data_from <= self::oldest()) {
            return;
        }
        $to = Carbon::parse($source->data_from)->subDay();
        $from = max($to->copy()->subDays(self::STEP_DAYS - 1)->toDateString(), self::oldest());
        $this->store($client, $source, $from, $to->toDateString());
        $source->update(['data_from' => $from]);
    }

    private function store(Google|Meta $client, PerformanceSource $source, string $from, string $to): array
    {
        $reports = $client->daily($source, $from, $to);
        DB::transaction(function () use ($reports, $source, $from, $to) {
            foreach ($reports as $report => $rows) {
                DB::table('performance_daily')->where('source_id', $source->id)->where('report', $report)->whereBetween('date', [$from, $to])->delete();
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('performance_daily')->insert(array_map(fn ($row) => ['source_id' => $source->id, 'report' => $report, 'label' => mb_substr($row['label'] ?? '', 0, 1000)] + $row, $chunk));
                }
            }
        });

        return $reports;
    }
}
