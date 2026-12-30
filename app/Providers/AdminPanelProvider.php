<?php

namespace App\Providers;

use App\Http\Middleware\RestrictAgentPanel;
use App\Mcp\CreateMarketingDraft;
use App\Mcp\MarketingServer;
use Illuminate\Support\Facades\Route;
use Sunrice\Admin\Assets\PluginBundle;
use Sunrice\Admin\Navigation\NavigationItem;
use Sunrice\Admin\Panel;
use Sunrice\Admin\PanelProvider;
use Sunrice\Admin\Permissions\Permission;
use Sunrice\McpOAuth\McpOAuthPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        $panel->path('admin')->brand('Marketing Engine')
            ->middleware([RestrictAgentPanel::class])
            ->plugin(McpOAuthPlugin::make())
            ->tools(...MarketingServer::TOOLS)
            ->tools(CreateMarketingDraft::class)
            ->permissions(
                Permission::make('marketing.manage', 'Manage leads and drafts', 'Marketing'),
                Permission::make('marketing.send', 'Launch email campaigns', 'Marketing'),
                Permission::make('marketing.connect', 'Connect performance data', 'Marketing'),
                Permission::make('marketing.agent', 'Research and propose marketing changes', 'Marketing'),
            )
            ->routes(fn () => Route::prefix('marketing')->middleware('can:marketing.manage')->group(base_path('routes/marketing.php')))
            ->bundle(PluginBundle::make('marketing')
                ->module(asset('marketing.js?v='.filemtime(public_path('marketing.js'))))
                ->style(asset('marketing.css?v='.filemtime(public_path('marketing.css'))))
                ->pages('Marketing/'));

        $pages = ['Overview' => 'chart-column', 'Reviews' => 'inbox', 'Business' => 'briefcase', 'Discover' => 'globe', 'Insights' => 'lightbulb', 'Content Ideas' => 'file-text', 'Prospects' => 'users', 'Competitors' => 'blocks', 'Campaigns' => 'megaphone', 'Performance' => 'search'];
        $sort = 0;
        foreach ($pages as $page => $icon) {
            $slug = strtolower(str_replace(' ', '-', $page));
            $panel->navigation(NavigationItem::make('marketing.'.$slug)->label($page)
                ->url('marketing/'.$slug)->icon($icon)->group('Marketing')->sort(++$sort)->permission('marketing.manage'));
        }

        return $panel;
    }
}
