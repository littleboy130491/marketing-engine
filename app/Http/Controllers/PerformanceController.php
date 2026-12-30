<?php

namespace App\Http\Controllers;

use App\Jobs\SyncPerformanceSource;
use App\Models\PerformanceConnection;
use App\Models\PerformancePost;
use App\Models\PerformanceSource;
use App\Services\Google;
use App\Services\Performance;
use App\Services\SourceException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** The Performance page: what is connected, what is followed, and the figures in short. */
class PerformanceController extends Controller
{
    /** Days back from the last day with figures. The others are calendar dates. */
    private const DAYS = ['7' => 7, '28' => 28, '90' => 90, '365' => 365];

    /** Shared with MarketingController, which renders every Marketing page. */
    public static function props(Request $request): array
    {
        $filter = self::filter($request);
        $canConnect = $request->user()->can('marketing.connect');
        $sources = PerformanceSource::active()->get()->sortBy(fn (PerformanceSource $source) => array_search($source->service, array_keys(PerformanceSource::SERVICES), true))->values();
        $connections = PerformanceConnection::all()->keyBy('provider')->map->only(['type', 'email', 'error', 'expires_on', 'missing']);
        $props = [
            'connections' => (object) $connections->all(),
            'sources' => $sources->map(fn (PerformanceSource $source) => $source->only(['id', 'service', 'name', 'external_id', 'data_from', 'data_to', 'synced_at', 'error', 'currency']) + self::summary($source, $filter)),
            'filter' => $filter,
            'services' => PerformanceSource::SERVICES,
            'providers' => PerformanceSource::PROVIDERS,
            'canConnect' => $canConnect,
            'oauthReady' => Google::oauthReady(),
            'serviceAccountReady' => Google::serviceAccountReady(),
            'redirectUri' => $canConnect ? Google::redirectUri() : null,
        ];
        foreach ($canConnect ? $connections->keys() : [] as $provider) {
            if ($request->query('choose') === $provider || $sources->whereIn('service', PerformanceSource::PROVIDERS[$provider])->isEmpty()) {
                $props['options'][$provider] = PerformanceSource::client($provider)->options();
            }
        }

        return $props;
    }

    /** From the address, so that a view can be shared. Anything odd falls back to the last 28 days. */
    private static function filter(Request $request): array
    {
        $pick = fn (string $key, array $allowed) => in_array($request->query($key), $allowed, true) ? $request->query($key) : $allowed[0];
        $date = fn (string $key) => is_string($value = $request->query($key)) && preg_match('/^\d{4}-\d\d-\d\d$/', $value) && strtotime($value) ? $value : null;
        $filter = ['range' => $pick('range', ['28', '7', '90', '365', 'month', 'last_month', 'custom']), 'compare' => $pick('compare', ['previous', 'last_year', 'none']), 'order' => $pick('order', ['top', 'rising', 'falling'])];
        [$from, $to] = match ($filter['range']) {
            'month' => [today()->startOfMonth()->toDateString(), today()->toDateString()],
            'last_month' => [today()->subMonthNoOverflow()->startOfMonth()->toDateString(), today()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'custom' => [$date('from'), $date('to')],
            default => [null, null],
        };
        if ($filter['range'] === 'custom' && (! $from || ! $to || $from > $to)) {
            $filter['range'] = '28';
            $from = $to = null;
        }

        return $filter + ['from' => $from, 'to' => $to, 'event' => is_string($request->query('event')) ? $request->query('event') : null];
    }

    private static function summary(PerformanceSource $source, array $filter): array
    {
        if (! $source->data_to) {
            return [];
        }
        $asked = isset(self::DAYS[$filter['range']]) ? Performance::lastDays($source, self::DAYS[$filter['range']]) : ['from' => $filter['from'], 'to' => $filter['to']];
        $posts = $source->social() ? ['posts' => $source->posts()->where('published_at', '>=', $asked['from'].' 00:00:00')->when($filter['to'], fn ($q, $to) => $q->where('published_at', '<=', $to.' 23:59:59'))
            ->latest('published_at')->limit(30)->get(['id', 'published_at', 'type', 'text', 'url', ...PerformancePost::METRICS])] : [];
        $period = Performance::covered($source, $asked);
        if (! $period) {
            return ['asked' => $asked] + $posts;
        }
        $wanted = match (true) {
            $filter['compare'] === 'none' => null,
            // So far this month against the same days of last month.
            $filter['range'] === 'month' && $filter['compare'] === 'previous' => array_map(fn ($date) => Carbon::parse($date)->subMonthNoOverflow()->toDateString(), $period),
            default => Performance::before($period, $filter['compare']),
        };
        $before = $wanted && Performance::covers($source, $wanted) ? $wanted : null;
        $order = $before ? $filter['order'] : 'top';
        $list = fn (string $report, string $title, ?string $event = null) => ['title' => $title, 'metric' => Performance::main($source->service, $report), 'rows' => Performance::rows($source, $report, $period, $before, order: $order, limit: 50, event: $event)];
        $lists = [];
        foreach (array_filter(PerformanceSource::REPORTS[$source->service]) as $report => $title) {
            $lists[] = $list($report, $title);
        }

        return ['asked' => $asked, 'period' => $period, 'before' => $before, 'no_comparison' => (bool) $wanted && ! $before, 'totals' => Performance::totals($source, $period, $before), 'lists' => $lists,
            'trend' => self::chart($source, $period, $before)] + $posts + ($source->service === 'analytics' ? ['events' => self::events($source, $period, $before, $filter['event'], $list)] : []);
    }

    /** One event close up: the one asked for, or the most frequent key event. */
    private static function events(PerformanceSource $source, array $period, ?array $before, ?string $name, \Closure $list): ?array
    {
        $all = Performance::rows($source, 'event', $period, $before, limit: 200);
        $chosen = collect($all)->firstWhere('label', $name) ?? collect($all)->sortByDesc('current.key_events')->first();
        if (! $chosen) {
            return null;
        }
        $lists = [];
        if (! in_array($chosen['label'], Google::EVERY_VISIT, true)) {
            foreach (PerformanceSource::EVENT_DETAILS as $report => $title) {
                $lists[] = $list($report, $title, $chosen['label']);
            }
        }

        return ['names' => array_map(fn ($row) => ['name' => $row['label'], 'count' => $row['current']['events'], 'key' => $row['current']['key_events'] > 0], $all),
            'chosen' => $chosen, 'trend' => self::chart($source, $period, $before, 'event', $chosen['label']), 'lists' => $lists];
    }

    /** Days up to three months, then whole weeks: a week cut off at the edge would look like a drop. */
    private static function chart(PerformanceSource $source, array $period, ?array $before, string $report = 'total', ?string $label = null): array
    {
        $interval = Carbon::parse($period['from'])->diffInDays($period['to']) > 92 ? 'week' : 'day';
        $points = fn (?array $range) => $range ? array_values(array_filter(Performance::trend($source, $range, $interval, $report, $label), fn ($step) => $interval === 'day' || $step['days'] === 7)) : [];

        return ['interval' => $interval, 'now' => $points($period), 'before' => $points($before)];
    }

    public function choose(Request $request, string $provider): RedirectResponse
    {
        $services = PerformanceSource::PROVIDERS[$provider];
        $input = $request->validate(array_fill_keys($services, 'nullable|string|max:255'));
        $client = PerformanceSource::client($provider);
        try {
            $options = $client->options();
            $chosen = [];
            foreach (array_filter($input) as $service => $id) {
                $option = collect($options[$service])->firstWhere('id', $id);
                if (! $option) {
                    return back()->withErrors([$service => 'The connected account has no access to this.']);
                }
                $chosen[$service] = $option + ['timezone' => $option['timezone'] ?? $client->timezone($service, $id), 'manager_id' => null, 'currency' => null];
            }
        } catch (SourceException $e) {
            return back()->withErrors([$provider => $e->getMessage()]);
        }
        // The figures of what is no longer followed stay, in case it is chosen again.
        $sources = DB::transaction(function () use ($chosen, $services) {
            PerformanceSource::whereIn('service', $services)->update(['active' => false]);

            return collect($chosen)->map(fn ($option, $service) => PerformanceSource::updateOrCreate(
                ['service' => $service, 'external_id' => $option['id']],
                Arr::only($option, ['name', 'timezone', 'manager_id', 'currency']) + ['active' => true, 'error' => null]));
        });
        $sources->each(fn (PerformanceSource $source) => SyncPerformanceSource::dispatch($source->id));

        return self::page()->with('success', $sources->isEmpty() ? 'Saved. Nothing is followed now.' : 'Saved. The first figures arrive in about a minute, older months after that.');
    }

    public function sync(): RedirectResponse
    {
        PerformanceSource::active()->pluck('id')->each(fn (int $id) => SyncPerformanceSource::dispatch($id));

        return back()->with('success', 'Syncing. Reload the page in about a minute.');
    }

    public function disconnect(Request $request, string $provider): RedirectResponse
    {
        $erase = $request->boolean('erase');
        if ($connection = PerformanceConnection::for($provider)) {
            PerformanceSource::client($provider)->revoke($connection);
            $connection->delete();
        }
        $sources = PerformanceSource::whereIn('service', PerformanceSource::PROVIDERS[$provider]);
        $erase ? $sources->delete() : $sources->update(['active' => false]);

        return self::page()->with('success', $erase ? 'Disconnected. The figures are deleted.' : 'Disconnected. The figures are kept.');
    }

    /** Runs a connection attempt and leads on to choosing what to follow. */
    public static function connected(string $provider, \Closure $connect): RedirectResponse
    {
        try {
            $connect();
        } catch (SourceException $e) {
            return self::page()->withErrors([$provider => $e->getMessage()]);
        }
        PerformanceSource::active()->whereIn('service', PerformanceSource::PROVIDERS[$provider])->pluck('id')->each(fn (int $id) => SyncPerformanceSource::dispatch($id));

        return self::page(['choose' => $provider])->with('success', ucfirst($provider).' is connected. Choose what to follow.');
    }

    public static function page(array $query = []): RedirectResponse
    {
        return redirect()->route('sunrice.admin.marketing', ['page' => 'performance'] + $query);
    }
}
