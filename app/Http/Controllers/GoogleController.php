<?php

namespace App\Http\Controllers;

use App\Services\Google;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Signing in with Google for the Performance page. */
class GoogleController extends Controller
{
    private const SESSION = 'marketing.google';

    public function __construct(private Google $google) {}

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
            return PerformanceController::page()->withErrors(['google' => 'This sign-in has expired. Connect again.']);
        }
        if (! is_string($code = $request->query('code'))) {
            return PerformanceController::page()->withErrors(['google' => 'Google access was not granted. Nothing changed.']);
        }

        return PerformanceController::connected('google', fn () => $this->google->connect($code, $own['verifier']));
    }

    public function serviceAccount(): RedirectResponse
    {
        abort_unless(Google::serviceAccountReady(), 404);

        return PerformanceController::connected('google', fn () => $this->google->connectServiceAccount());
    }
}
