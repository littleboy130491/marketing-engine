<?php

namespace App\Mcp;

use App\Models\Account;
use App\Models\Business;
use App\Models\Campaign;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Render personalized copy for a prospect using a saved campaign ID or unsaved subject and body. No messages are sent. Returns missing variables as validation errors.')]
class PreviewMarketingMessage extends MarketingTool
{
    protected string $name = 'preview_marketing_message';

    public function schema(JsonSchema $schema): array
    {
        return ['prospect_id' => $schema->integer()->required(), 'campaign_id' => $schema->integer(), 'subject' => $schema->string(), 'body' => $schema->string(), 'cta' => $schema->string(), 'destination' => $schema->string()];
    }

    public function handle(Request $request): Response
    {
        $this->check();
        $a = $request->validate(['prospect_id' => 'required|integer|min:1', 'campaign_id' => 'sometimes|integer|min:1']);
        $person = Account::where('kind', 'prospects')->find($a['prospect_id']);
        if (! $person) {
            return Response::error('Prospect not found.');
        }
        if (isset($a['campaign_id'])) {
            $draft = Campaign::find($a['campaign_id']);
        } else {
            $draft = new Campaign($request->validate(array_intersect_key(Campaign::draftRules(), array_flip(['body', 'subject', 'cta', 'destination']))));
        }
        if (! $draft) {
            return Response::error('Campaign not found.');
        }

        return $this->json($draft->renderFor($person, Business::first() ?? new Business) + ['eligible_for_email' => Account::eligible()->whereKey($person)->exists(), 'segment_matches' => blank($draft->segment) || $person->segment === $draft->segment]);
    }
}
