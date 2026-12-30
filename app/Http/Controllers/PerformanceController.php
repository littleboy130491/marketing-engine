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
use Illuminate\Support\Facades\DB;

/** The Performance page: what is connected, what is followed, and the figures in short. */
class PerformanceController extends Controller
{
    /** Shared with MarketingController, which renders every Marketing page. */
    public static function props(Request $request): array
    {
        $canConnect = $request->user()->can('marketing.connect');
        $sources = PerformanceSource::active()->get()->sortBy(fn (PerformanceSource $source) => array_search($source->service, array_keys(PerformanceSource::SERVICES), true))->values();
        $connections = PerformanceConnection::all()->keyBy('provider')->map->only(['type', 'email', 'error', 'expires_on', 'missing']);
        $props = [
            'connections' => (object) $connections->all(),
            'sources' => $sources->map(fn (PerformanceSource $source) => $source->only(['id', 'service', 'name', 'external_id', 'data_from', 'data_to', 'synced_at', 'error', 'currency']) + self::summary($source)),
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

    private static function summary(PerformanceSource $source): array
    {
        if (! $source->data_to) {
            return [];
        }
        $period = Performance::lastDays($source);
        $before = Performance::before($period, 'previous');
        $before = Performance::covers($source, $before) ? $before : null;
        $lists = [];
        foreach (array_filter(PerformanceSource::REPORTS[$source->service]) as $report => $title) {
            $lists[] = ['title' => $title, 'metric' => Performance::main($source->service, $report), 'rows' => Performance::rows($source, $report, $period, $before, limit: 8)];
        }

        return ['period' => $period, 'before' => $before, 'totals' => Performance::totals($source, $period, $before), 'lists' => $lists]
            + ($source->social() ? ['posts' => $source->posts()->latest('published_at')->limit(8)->get(['id', 'published_at', 'type', 'text', 'url', ...PerformancePost::METRICS])] : []);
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
