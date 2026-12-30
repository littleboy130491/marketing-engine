<?php

namespace App\Http\Controllers;

use App\Jobs\SyncGoogleSource;
use App\Models\GoogleConnection;
use App\Models\GoogleSource;
use App\Services\Google;
use App\Services\GoogleException;
use App\Services\Performance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** The Performance page: connecting Google, choosing what to follow, and the figures in short. */
class GoogleController extends Controller
{
    private const SESSION = 'marketing.google';

    public function __construct(private Google $google) {}

    /** Shared with MarketingController, which renders every Marketing page. */
    public static function props(Request $request): array
    {
        $connection = GoogleConnection::first();
        $canConnect = $request->user()->can('marketing.connect');
        $sources = GoogleSource::active()->orderByDesc('service')->get();
        $props = [
            'connection' => $connection?->only(['type', 'email', 'error']),
            'sources' => $sources->map(fn (GoogleSource $source) => $source->only(['id', 'service', 'name', 'external_id', 'data_from', 'data_to', 'synced_at', 'error', 'currency']) + self::summary($source)),
            'services' => GoogleSource::SERVICES,
            'canConnect' => $canConnect,
            'oauthReady' => Google::oauthReady(),
            'serviceAccountReady' => Google::serviceAccountReady(),
            'redirectUri' => $canConnect ? Google::redirectUri() : null,
        ];
        if ($connection && $canConnect && ($sources->isEmpty() || $request->boolean('choose'))) {
            $props['options'] = app(Google::class)->options();
        }

        return $props;
    }

    private static function summary(GoogleSource $source): array
    {
        if (! $source->data_to) {
            return [];
        }
        $period = Performance::lastDays($source);
        $before = Performance::before($period, 'previous');
        $before = Performance::covers($source, $before) ? $before : null;
        $lists = [];
        foreach (array_filter(GoogleSource::REPORTS[$source->service]) as $report => $title) {
            $lists[] = ['title' => $title, 'metric' => Performance::main($source->service, $report), 'rows' => Performance::rows($source, $report, $period, $before, limit: 8)];
        }

        return ['period' => $period, 'before' => $before, 'totals' => Performance::totals($source, $period, $before), 'lists' => $lists];
    }

    public function connect(Request $request)
    {
        abort_unless(Google::oauthReady(), 404);
        $request->session()->put(self::SESSION, $own = ['state' => Str::random(40), 'verifier' => Str::random(64)]);

        return Inertia::location($this->google->consentUrl($own['state'], $own['verifier']));
    }

    public function callback(Request $request): RedirectResponse
    {
        $own = $request->session()->pull(self::SESSION);
        if (! $own || ! is_string($request->query('state')) || ! hash_equals($own['state'], $request->query('state'))) {
            return $this->page()->withErrors(['google' => 'This sign-in has expired. Connect again.']);
        }
        if (! is_string($code = $request->query('code'))) {
            return $this->page()->withErrors(['google' => 'Google access was not granted. Nothing changed.']);
        }

        return $this->attempt(fn () => $this->google->connect($code, $own['verifier']));
    }

    public function serviceAccount(): RedirectResponse
    {
        abort_unless(Google::serviceAccountReady(), 404);

        return $this->attempt(fn () => $this->google->connectServiceAccount());
    }

    public function choose(Request $request): RedirectResponse
    {
        $input = $request->validate(array_fill_keys(array_keys(GoogleSource::SERVICES), 'nullable|string|max:255'));
        try {
            $options = $this->google->options();
            $chosen = [];
            foreach (array_filter($input) as $service => $id) {
                $option = collect($options[$service])->firstWhere('id', $id);
                if (! $option) {
                    return back()->withErrors([$service => 'The connected account has no access to this.']);
                }
                $chosen[$service] = $option + ['timezone' => $option['timezone'] ?? $this->google->timezone($service, $id), 'manager_id' => null, 'currency' => null];
            }
        } catch (GoogleException $e) {
            return back()->withErrors(['google' => $e->getMessage()]);
        }
        // The figures of a property that is no longer followed stay, in case it is chosen again.
        $sources = DB::transaction(function () use ($chosen) {
            GoogleSource::query()->update(['active' => false]);

            return collect($chosen)->map(fn ($option, $service) => GoogleSource::updateOrCreate(
                ['service' => $service, 'external_id' => $option['id']],
                Arr::only($option, ['name', 'timezone', 'manager_id', 'currency']) + ['active' => true, 'error' => null]));
        });
        $sources->each(fn (GoogleSource $source) => SyncGoogleSource::dispatch($source->id));

        return $this->page()->with('success', $sources->isEmpty() ? 'Saved. Nothing is followed now.' : 'Saved. The first figures arrive in about a minute, older months after that.');
    }

    public function sync(): RedirectResponse
    {
        GoogleSource::active()->pluck('id')->each(fn (int $id) => SyncGoogleSource::dispatch($id));

        return back()->with('success', 'Syncing. Reload the page in about a minute.');
    }

    public function disconnect(Request $request): RedirectResponse
    {
        $erase = $request->boolean('erase');
        if ($connection = GoogleConnection::first()) {
            $this->google->revoke($connection);
            $connection->delete();
        }
        $erase ? GoogleSource::query()->delete() : GoogleSource::query()->update(['active' => false]);

        return $this->page()->with('success', $erase ? 'Disconnected. The figures are deleted.' : 'Disconnected. The figures are kept.');
    }

    private function attempt(\Closure $connect): RedirectResponse
    {
        try {
            $connect();
        } catch (GoogleException $e) {
            return $this->page()->withErrors(['google' => $e->getMessage()]);
        }
        GoogleSource::active()->pluck('id')->each(fn (int $id) => SyncGoogleSource::dispatch($id));

        return $this->page(['choose' => 1])->with('success', 'Google is connected. Choose what to follow.');
    }

    private function page(array $query = []): RedirectResponse
    {
        return redirect()->route('sunrice.admin.marketing', ['page' => 'performance'] + $query);
    }
}
