<?php

namespace App\Services;

use App\Models\GoogleSource;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Adds up the stored daily figures and compares periods. */
class Performance
{
    public const METRICS = ['search_console' => ['clicks', 'impressions'], 'analytics' => ['sessions', 'engaged_sessions', 'key_events'], 'google_ads' => ['cost', 'clicks', 'impressions', 'conversions']];

    /** What rows are ranked and compared by, unless asked otherwise. */
    public static function main(string $service, string $report = 'total'): string
    {
        return match (true) {
            $report === 'event' => 'key_events',
            $report === 'conversion' => 'conversions',
            default => ['search_console' => 'clicks', 'analytics' => 'sessions', 'google_ads' => 'cost'][$service],
        };
    }

    /** The last days with data, and the same number of days before. */
    public static function lastDays(GoogleSource $source, int $days = 28): array
    {
        $to = Carbon::parse($source->data_to);

        return ['from' => $to->copy()->subDays($days - 1)->toDateString(), 'to' => $to->toDateString()];
    }

    /** @return array{from: string, to: string} */
    public static function before(array $period, string $compare): array
    {
        [$from, $to] = [Carbon::parse($period['from']), Carbon::parse($period['to'])];
        if ($compare === 'last_year') {
            // 52 weeks, so weekdays line up.
            return ['from' => $from->subDays(364)->toDateString(), 'to' => $to->subDays(364)->toDateString()];
        }
        // Whole months are compared with whole months.
        if ($from->isStartOfMonth() && $to->isSameDay($to->copy()->endOfMonth())) {
            $months = (int) $from->diffInMonths($to->copy()->addDay()->startOfDay());

            return ['from' => $from->copy()->subMonthsNoOverflow($months)->toDateString(), 'to' => $from->copy()->subDay()->toDateString()];
        }
        $days = (int) $from->diffInDays($to) + 1;

        return ['from' => $from->copy()->subDays($days)->toDateString(), 'to' => $from->copy()->subDay()->toDateString()];
    }

    public static function covers(GoogleSource $source, array $period): bool
    {
        return $source->data_from && $source->data_from <= $period['from'] && $source->data_to >= $period['to'];
    }

    public static function totals(GoogleSource $source, array $period, ?array $before = null): array
    {
        return self::rows($source, 'total', $period, $before, limit: 1)[0] ?? ['current' => self::figures($source->service, null)];
    }

    /** @return list<array<string, mixed>> */
    public static function rows(GoogleSource $source, string $report, array $period, ?array $before = null, ?string $contains = null, string $order = 'top', int $limit = 25, ?string $metric = null): array
    {
        $main = $metric ?? self::main($source->service, $report);
        $second = $source->service === 'analytics' ? 'key_events' : 'impressions';
        $query = DB::table('google_daily')->where('source_id', $source->id)->where('report', $report)->groupBy('label')->select('label');
        $query->where(function (Builder $q) use ($period, $before) {
            $q->whereBetween('date', [$period['from'], $period['to']]);
            if ($before) {
                $q->orWhereBetween('date', [$before['from'], $before['to']]);
            }
        });
        if (filled($contains)) {
            $query->whereRaw('instr(lower(label), lower(?)) > 0', [$contains]);
        }
        foreach (['now' => $period, 'before' => $before] as $name => $range) {
            if (! $range) {
                continue;
            }
            foreach (self::METRICS[$source->service] as $column) {
                $query->selectRaw("sum(case when date between ? and ? then $column end) as {$name}_$column", [$range['from'], $range['to']]);
            }
            if ($source->service === 'search_console') {
                $query->selectRaw("sum(case when date between ? and ? then position * impressions end) as {$name}_position", [$range['from'], $range['to']]);
            }
        }
        $change = "coalesce(now_$main, 0) - coalesce(before_$main, 0)";
        match (true) {
            $before && $order === 'falling' => $query->orderByRaw($change),
            $before && $order === 'rising' => $query->orderByRaw("$change desc"),
            default => $query->orderByRaw("coalesce(now_$main, 0) desc"),
        };

        return $query->orderByRaw("coalesce(now_$second, 0) desc")->orderBy('label')->limit($limit)->get()->map(function ($row) use ($source, $report, $before, $main) {
            $now = self::figures($source->service, $row, 'now', $report);
            $result = $report === 'total' ? [] : ['label' => $row->label];
            $result['current'] = $now;
            if ($before) {
                $old = self::figures($source->service, $row, 'before', $report);
                $result += ['previous' => $old, 'change' => round($now[$main] - $old[$main], 2), 'change_percent' => $old[$main] > 0 ? round(($now[$main] - $old[$main]) * 100 / $old[$main], 1) : null];
            }

            return $result;
        })->all();
    }

    /** @return list<array<string, mixed>> */
    public static function trend(GoogleSource $source, array $period, string $interval, string $report = 'total', ?string $label = null): array
    {
        $rows = DB::table('google_daily')->where('source_id', $source->id)->where('report', $report)->when($label !== null, fn ($q) => $q->where('label', $label))
            ->whereBetween('date', [$period['from'], $period['to']])->orderBy('date')->get();

        return $rows->groupBy(fn ($row) => match ($interval) {
            'month' => substr($row->date, 0, 7),
            'week' => Carbon::parse($row->date)->startOfWeek()->toDateString(),
            default => substr($row->date, 0, 10),
        })->map(function ($group, $start) use ($source) {
            $sum = (object) array_map(fn ($metric) => $group->sum($metric), array_combine(self::METRICS[$source->service], self::METRICS[$source->service]));
            $sum->position = $group->sum(fn ($row) => $row->position * $row->impressions);

            return ['start' => (string) $start, 'days' => $group->pluck('date')->unique()->count()] + self::figures($source->service, $sum);
        })->values()->all();
    }

    private static function figures(string $service, ?object $row, string $prefix = '', string $report = 'total'): array
    {
        $get = fn (string $key) => $row->{$prefix === '' ? $key : $prefix.'_'.$key} ?? 0;
        // These lists only count events: the other figures would read as zero.
        if (in_array($report, ['event', 'conversion'], true)) {
            return [self::main($service, $report) => round((float) $get(self::main($service, $report)), 1)];
        }
        if ($service === 'google_ads') {
            [$cost, $clicks, $impressions, $conversions] = [(float) $get('cost'), (int) $get('clicks'), (int) $get('impressions'), (float) $get('conversions')];

            return ['cost' => round($cost, 2), 'clicks' => $clicks, 'impressions' => $impressions, 'conversions' => round($conversions, 1),
                'ctr_percent' => $impressions ? round($clicks * 100 / $impressions, 2) : null,
                'cost_per_click' => $clicks ? round($cost / $clicks, 2) : null,
                'cost_per_conversion' => $conversions > 0 ? round($cost / $conversions, 2) : null];
        }
        if ($service === 'search_console') {
            $impressions = (int) $get('impressions');

            return ['clicks' => (int) $get('clicks'), 'impressions' => $impressions,
                'ctr_percent' => $impressions ? round($get('clicks') * 100 / $impressions, 2) : null,
                'average_position' => $impressions ? round($get('position') / $impressions, 1) : null];
        }
        $sessions = (int) $get('sessions');

        return ['sessions' => $sessions, 'engaged_percent' => $sessions ? round($get('engaged_sessions') * 100 / $sessions, 1) : null, 'key_events' => round((float) $get('key_events'), 1)];
    }
}
