<?php

namespace App\Mcp;

use App\Models\Account;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\Delivery;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Analyze pipeline stages, qualification gaps, overdue follow-ups, email eligibility, acquisition targets and campaign outcomes. Optional segment filters prospects and campaigns. Monthly targets are business-wide. SMTP acceptance does not establish delivery or conversion.')]
class MarketingAnalysis extends MarketingTool
{
    protected string $name = 'marketing_analysis';

    public function schema(JsonSchema $schema): array
    {
        return ['segment' => $schema->string(), 'page' => $schema->integer()];
    }

    public function handle(Request $request): Response
    {
        $this->check();
        $args = $request->validate(['segment' => 'sometimes|string|max:250', 'page' => 'sometimes|integer|min:1']);
        $leads = Account::where('kind', 'prospects');
        $campaigns = Campaign::query();
        if (isset($args['segment'])) {
            $leads->where('segment', $args['segment']);
            $campaigns->where('segment', $args['segment']);
        }
        $data = ['stages' => (clone $leads)->selectRaw('stage,count(*) as total')->groupBy('stage')->pluck('total', 'stage'), 'eligible' => (clone $leads)->eligible()->count()];
        $leads->whereNotIn('stage', ['Won', 'Archived']);
        $data['due'] = (clone $leads)->where('follow_up', '<=', today()->toDateString())->orderBy('follow_up')->limit(25)->get(['id', 'company', 'next_action', 'follow_up']);
        $data['recommended_actions'] = $leads->select('id', 'kind', 'stage', 'fit', 'pain', 'need', 'timing', 'authority', 'funding')->lazyById()->countBy(fn ($lead) => $lead->recommendation)->all();
        $profile = Business::first();
        if ($profile?->revenue_goal > 0 && $profile->deal_value > 0 && $profile->close_rate > 0) {
            $wins = ceil($profile->revenue_goal / $profile->deal_value);
            $required = ceil($wins * 100 / $profile->close_rate);
            $data['monthly_plan'] = ['currency' => $profile->currency, 'customers' => $wins, 'qualified_leads' => $required, 'cost_per_qualified_lead' => $profile->budget !== null ? round($profile->budget / $required, 2) : null, 'capacity_gap' => $profile->capacity !== null ? max(0, $wins - $profile->capacity) : null];
        }
        $page = $campaigns->latest('id')->paginate(15, ['id', 'title', 'segment', 'metric', 'target', 'spend_limit', 'decision_rule', 'outcomes', 'launched_at'], 'page', $args['page'] ?? 1);
        $data['campaign_pages'] = $page->lastPage();
        $data['campaigns'] = $page->getCollection()->map(function ($campaign) {
            $o = $campaign->outcomes;
            $n = $o[$campaign->metric ?: 'Qualified leads'] ?? null;

            return $campaign->toArray() + ['cost_per_result' => $n > 0 ? round($o['spend'] / $n, 2) : null, 'target_met' => $n !== null && $campaign->target ? $n >= $campaign->target : null];
        });
        $data['smtp_counts_for_page'] = Delivery::whereIn('campaign_id', $page->pluck('id'))->selectRaw('campaign_id,status,count(*) as total')->groupBy('campaign_id', 'status')->get();

        return $this->json($data);
    }
}
