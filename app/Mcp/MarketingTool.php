<?php

namespace App\Mcp;

use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

abstract class MarketingTool extends Tool
{
    protected function check(): void
    {
        Gate::authorize('marketing.assist');
    }

    protected function json(mixed $data): Response
    {
        return Response::json($data);
    }
}
