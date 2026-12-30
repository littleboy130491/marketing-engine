<?php

namespace App\Http\Controllers;

use App\Services\Meta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Connecting Meta with the token of a system user. It is checked, stored encrypted and never shown again. */
class MetaController extends Controller
{
    public function connect(Request $request, Meta $meta): RedirectResponse
    {
        $request->merge(['token' => is_string($request->input('token')) ? trim($request->input('token')) : null]);
        $token = $request->validate(['token' => ['required', 'string', 'max:1000', 'regex:/^[A-Za-z0-9_|-]{40,}$/']], ['token.*' => 'Paste the whole token from Meta Business settings.'])['token'];

        return PerformanceController::connected('meta', fn () => $meta->connect($token));
    }
}
