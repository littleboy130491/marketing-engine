<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictAgentPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        // Sunrice requires panel access for token authentication as well.
        $user = $request->user();
        if ($user && $user->can('marketing.agent') && ! $user->can('marketing.manage')) {
            abort_unless($request->routeIs('sunrice.admin.logout'), 403);
        }

        return $next($request);
    }
}
