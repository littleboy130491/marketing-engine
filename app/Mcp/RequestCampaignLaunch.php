<?php

namespace App\Mcp;

use App\Models\Account;
use App\Models\Business;
use App\Models\Campaign;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Auth;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Ask a person to send a saved email campaign to chosen prospects. Nothing is sent by this tool: a person checks the message and recipients under Marketing → Campaigns and confirms there. Replaces an earlier request for the same campaign. Preview the message first with preview_marketing_message, which also tells who is eligible.')]
class RequestCampaignLaunch extends MarketingTool
{
    protected string $name = 'request_campaign_launch';

    public function schema(JsonSchema $schema): array
    {
        return [
            'campaign_id' => $schema->integer()->description('A saved, unsent email campaign.')->required(),
            'prospect_ids' => $schema->array()->items($schema->integer())->min(1)->max(500)->description('Qualified prospects with recorded consent, in the campaign segment if it has one.')->required(),
            'reason' => $schema->string()->max(2000)->description('Why this message, these recipients and now.')->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $this->check();
        $a = $request->validate(['campaign_id' => 'required|integer|min:1', 'prospect_ids' => 'required|array|min:1|max:500', 'prospect_ids.*' => 'integer|distinct', 'reason' => 'required|string|max:2000']);
        $campaign = Campaign::find($a['campaign_id']);
        if (! $campaign || $campaign->channel !== 'Email' || $campaign->launched_at) {
            return Response::error('No unsent email campaign with this ID.');
        }
        $people = Account::eligible()->whereKey($a['prospect_ids'])->when(filled($campaign->segment), fn ($q) => $q->where('segment', $campaign->segment))->get();
        if ($missing = array_diff($a['prospect_ids'], $people->modelKeys())) {
            return Response::error('Not eligible for this campaign (needs stage Qualified, an email with recorded consent, no unsubscribe, a matching segment): '.implode(', ', $missing));
        }
        $business = Business::first() ?? new Business;
        $people->each(fn (Account $person) => $campaign->renderFor($person, $business)); // a missing placeholder value fails here, not at launch

        // A query update, so a launch at the same moment wins.
        $saved = Campaign::whereKey($campaign)->whereNull('launched_at')->update(['launch_request' => json_encode(['ids' => $people->modelKeys(), 'reason' => $a['reason'], 'agent' => Auth::user()?->email, 'at' => now()->toIso8601String()], JSON_THROW_ON_ERROR)]);

        return $saved ? $this->json(['campaign_id' => $campaign->id, 'status' => 'waiting for a person to confirm', 'recipients' => $people->count(), 'live_sending' => (bool) Campaign::enabled()]) : Response::error('This campaign has just been launched.');
    }
}
