<?php

namespace App\Mcp;

use Illuminate\Support\Facades\Gate;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Resource;

class MarketingGuide extends Resource
{
    protected string $name = 'marketing_guide';

    protected string $description = 'Marketing agent guide with tools, prompts, examples and approval rules.';

    protected string $uri = 'marketing://docs/guide';

    protected string $mimeType = 'text/markdown';

    public static function markdown(): string
    {
        return file_get_contents(base_path('MCP.md'));
    }

    public function handle(): Response
    {
        Gate::authorize('marketing.assist');

        return Response::text(self::markdown());
    }
}
