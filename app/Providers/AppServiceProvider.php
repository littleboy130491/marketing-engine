<?php

namespace App\Providers;

use App\Mcp\CreateMarketingDraft;
use App\Mcp\MarketingServer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;
use Sunrice\Facades\Sunrice;
use Sunrice\Mcp\AuthenticateToken;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Sunrice::registerPermission('marketing.manage', 'Manage leads and drafts', 'Marketing');
        Sunrice::registerPermission('marketing.send', 'Launch email campaigns', 'Marketing');
        Sunrice::registerPermission('marketing.agent', 'Research and propose marketing changes', 'Marketing');
        Gate::define('marketing.assist', fn ($user) => $user->can('marketing.agent') || $user->can('marketing.manage'));
        foreach (MarketingServer::TOOLS as $tool) {
            Sunrice::registerMcpTool($tool);
        }
        if (config('sunrice.mcp.enabled')) {
            Mcp::web('/mcp/marketing', MarketingServer::class)->middleware(['throttle:sunrice-mcp', AuthenticateToken::class, 'can:marketing.assist'])->name('marketing.mcp');
            Mcp::local('marketing', MarketingServer::class);
        }
        Sunrice::registerMcpTool(CreateMarketingDraft::class);
        Sunrice::registerAdminScript('marketing.js?v='.filemtime(public_path('marketing.js')));
        Sunrice::registerAdminStyle('marketing.css?v='.filemtime(public_path('marketing.css')));
        Sunrice::adminRoutes(fn () => Route::prefix('marketing')->middleware('can:marketing.manage')->group(base_path('routes/marketing.php')));
        foreach (['Overview' => 'chart-column', 'Reviews' => 'inbox', 'Business' => 'briefcase', 'Discover' => 'globe', 'Prospects' => 'users', 'Competitors' => 'blocks', 'Campaigns' => 'megaphone'] as $page => $icon) {
            Sunrice::addNavigationItem($page, 'marketing/'.strtolower($page), $icon, group: 'Marketing', can: 'marketing.manage');
        }
        Sunrice::navigationUsing(function (array $groups) {
            $ordered = collect($groups)->sortBy(fn ($group) => $group['label'] === 'Marketing' ? 0 : 1);
            if (! request()->routeIs('sunrice.admin.marketing')) {
                return $ordered->values()->all();
            }

            // The Sunrice dashboard keeps the full CMS navigation.
            $workspace = $ordered->firstWhere('label', 'Manage')['items'] ?? [];

            return [
                $ordered->firstWhere('label', 'Marketing'),
                ['label' => 'Workspace', 'items' => collect($workspace)->whereIn('href', ['ai-access', 'settings', 'activity', 'users'])->values()->all()],
            ];
        });
    }
}
