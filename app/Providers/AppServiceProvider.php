<?php

namespace App\Providers;

use App\Mcp\MarketingServer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;
use Sunrice\Admin\Http\Middleware\AuthenticateAiToken;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('marketing.assist', fn ($user) => $user->can('marketing.agent') || $user->can('marketing.manage'));

        if (config('sunrice-admin.ai.enabled')) {
            Mcp::web('/mcp/marketing', MarketingServer::class)
                ->middleware(['throttle:sunrice-ai-preauth', AuthenticateAiToken::class, 'throttle:sunrice-ai', 'can:marketing.assist'])
                ->name('marketing.mcp');
            Mcp::local('marketing', MarketingServer::class);
        }
    }
}
