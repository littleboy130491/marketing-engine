<?php

namespace App\Services;

use App\Models\PerformanceSource;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Adds up the stored daily figures and compares periods. */
class Performance
{
    public const METRICS = ['search_console' => ['clicks', 'impressions'], 'analytics' => ['sessions', 'engaged_sessions', 'key_events', 'events'], 'google_ads' => ['cost', 'clicks', 'impressions', 'conversions'],
        'meta_ads' => ['cost', 'clicks', 'impressions', 'conversions'], 'instagram' => ['views', 'interactions', 'profile_views', 'clicks'], 'facebook' => ['views', 'interactions', 'profile_views']];

    /** Lists that only count one thing. */
    private const COUNTS = ['event' => 'events', 'event_source' => 'events', 'event_page' => 'events', 'conversion' => 'conversions', 'result' => 'conversions', 'action' => 'conversions'];

    /** What rows are ranked and compared by, unless asked otherwise. */
    public static function main(string $service, string $report = 'total'): string
    {
        return self::COUNTS[$report] ?? ['search_console' => 'clicks', 'analytics' => 'sessions', 'google_ads' => 'cost', 'meta_ads' => 'cost', 'instagram' => 'views', 'facebook' => 'views'][$service];
    }

    /** The last days with data, and the same number of days before. */
    public static function lastDays(PerformanceSource $source, int $days = 28): array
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

    public static function covers(PerformanceSource $source, array $period): bool
    {
        return $source->data_from && $source->data_from <= $period['from'] && $source->data_to >= $period['to'];
    }

    /** What can be ranked, compared and asked for. */
    public static function metrics(string $service, string $report): array
    {
        return match (true) {
            self::isEvent($report) => ['events', 'key_events'],
            isset(self::COUNTS[$report]) => [self::COUNTS[$report]],
            $service === 'analytics' => ['sessions', 'engaged_sessions', 'key_events'],
            default => self::METRICS[$service],
        };
    }

    private static function isEvent(string $report): bool
    {
        return in_array($report, ['event', 'event_source', 'event_page'], true);
    }

    /** The part of a period that has figures, or null. */
    public static function covered(PerformanceSource $source, array $period): ?array
    {
        $part = ['from' => max($period['from'], $source->data_from), 'to' => min($period['to'], $source->data_to)];

        return $source->data_from && $part['from'] <= $part['to'] ? $part : null;
    }

    public static function totals(PerformanceSource $source, array $period, ?array $before = null): array
    {
        $totals = self::rows($source, 'total', $period, $before, limit: 1)[0] ?? ['current' => self::figures($source->service, null)];
        if ($source->social()) {
            // A state, not something to add up: how many there were at the end.
            foreach (['current' => $period, 'previous' => $before] as $key => $range) {
                if (isset($totals[$key])) {
                    $totals[$key]['followers'] = DB::table('performance_daily')->where('source_id', $source->id)->where('report', 'total')->whereNotNull('followers')
                        ->whereBetween('date', [$range['from'], $range['to']])->orderByDesc('date')->value('followers');
                }
            }
        }

        return $totals;
    }

    /** @return list<array<string, mixed>> */
    public static function rows(PerformanceSource $source, string $report, array $period, ?array $before = null, ?string $contains = null, string $order = 'top', int $limit = 25, ?string $metric = null, ?string $event = null): array
    {
        $main = $metric ?? self::main($source->service, $report);
        $second = match (true) {
            $source->service === 'analytics' => 'key_events',
            $source->social() => 'interactions',
            default => 'impressions',
        };
        $query = DB::table('performance_daily')->where('source_id', $source->id)->where('report', $report);
        // For one event, the rows are the places it came from.
        $event === null ? $query->groupBy('label')->select('label') : $query->where('label', $event)->groupBy('detail')->select('detail as label');
        $query->where(function (Builder $q) use ($period, $before) {
            $q->whereBetween('date', [$period['from'], $period['to']]);
            if ($before) {
                $q->orWhereBetween('date', [$before['from'], $before['to']]);
            }
        });
        if (filled($contains)) {
            $query->whereRaw('instr(lower('.($event === null ? 'label' : 'detail').'), lower(?)) > 0', [$contains]);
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
            if ($source->social()) {
                $query->selectRaw("avg(case when date between ? and ? then reach end) as {$name}_reach", [$range['from'], $range['to']]);
            }
        }
        $change = "coalesce(now_$main, 0) - coalesce(before_$main, 0)";
        match (true) {
            $before && $order === 'falling' => $query->orderByRaw($change),
            $before && $order === 'rising' => $query->orderByRaw("$change desc"),
            default => $query->orderByRaw("coalesce(now_$main, 0) desc"),
        };

        return $query->orderByRaw("coalesce(now_$second, 0) desc")->orderBy($event === null ? 'label' : 'detail')->limit($limit)->get()->map(function ($row) use ($source, $report, $before, $main) {
            $now = self::figures($source->service, $row, 'now', $report);
            $result = $report === 'total' ? [] : ['label' => $row->label];
            $result['current'] = $now;
            if ($before) {
                $old = self::figures($source->service, $row, 'before', $report);
                $result += ['previous' => $old, 'change' => round(($now[$main] ?? 0) - ($old[$main] ?? 0), 2), 'change_percent' => $old[$main] > 0 ? round(($now[$main] - $old[$main]) * 100 / $old[$main], 1) : null];
            }

            return $result;
        })->all();
    }

    /**
     * Figures per day, week or month. A day without a row had nothing to count, except for social media, where it is unknown.
     *
     * @return list<array<string, mixed>>
     */
    public static function trend(PerformanceSource $source, array $period, string $interval, string $report = 'total', ?string $label = null, ?string $event = null): array
    {
        $period = self::covered($source, $period);
        if (! $period) {
            return [];
        }
        $rows = DB::table('performance_daily')->where('source_id', $source->id)->where('report', $report)
            ->when($event !== null, fn ($q) => $q->where('label', $event))
            ->when($label !== null, fn ($q) => $q->where($event === null ? 'label' : 'detail', $label))
            ->whereBetween('date', [$period['from'], $period['to']])->orderBy('date')->get();
        $start = fn (string $date) => match ($interval) {
            'month' => substr($date, 0, 7),
            'week' => Carbon::parse($date)->startOfWeek()->toDateString(),
            default => substr($date, 0, 10),
        };
        $groups = $rows->groupBy(fn ($row) => $start($row->date));
        $steps = [];
        for ($day = Carbon::parse($period['from']); $day->toDateString() <= $period['to']; $day->addDay()) {
            $steps[$start($day->toDateString())] = ($steps[$start($day->toDateString())] ?? 0) + 1;
        }
        $result = [];
        foreach ($steps as $step => $days) {
            $group = $groups->get($step, collect());
            if ($source->social() && $group->isEmpty()) {
                continue;
            }
            $sum = (object) array_map(fn ($metric) => $group->whereNotNull($metric)->isEmpty() ? null : $group->sum($metric), array_combine(self::METRICS[$source->service], self::METRICS[$source->service]));
            $sum->position = $group->sum(fn ($row) => $row->position * $row->impressions);
            $sum->reach = $group->avg('reach');
            $result[] = ['start' => (string) $step, 'days' => $source->social() ? $group->pluck('date')->unique()->count() : $days] + self::figures($source->service, $sum, '', $report)
                + ($source->social() ? ['followers' => $group->whereNotNull('followers')->last()?->followers] : []);
        }

        return $result;
    }

    private static function figures(string $service, ?object $row, string $prefix = '', string $report = 'total'): array
    {
        $get = fn (string $key) => $row->{$prefix === '' ? $key : $prefix.'_'.$key} ?? 0;
        // These lists only count events: the other figures would read as zero.
        if (self::isEvent($report)) {
            return ['events' => (int) $get('events'), 'key_events' => round((float) $get('key_events'), 1)];
        }
        if (isset(self::COUNTS[$report])) {
            return [self::COUNTS[$report] => round((float) $get(self::COUNTS[$report]), 1)];
        }
        if (in_array($service, PerformanceSource::SOCIAL, true)) {
            // Adding up daily reach would count the same people again every day, so it is an average. What Meta left out stays unknown.
            $known = fn (string $key) => ($value = $row->{$prefix === '' ? $key : $prefix.'_'.$key} ?? null) === null ? null : (int) round((float) $value);

            return array_combine(self::METRICS[$service], array_map($known, self::METRICS[$service])) + ['average_daily_reach' => $known('reach')];
        }
        if (in_array($service, ['google_ads', 'meta_ads'], true)) {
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
