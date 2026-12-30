<?php

namespace App\Mcp;

use App\Models\MarketingReview;
use App\Services\AdditionalFields;
use App\Services\Editorial;
use App\Services\ProfileLinks;
use App\Services\Strategy;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;

abstract class ProposeRecord extends MarketingTool
{
    protected const KIND = '';

    public function schema(JsonSchema $schema): array
    {
        $guidance = [
            'name' => 'Trading name of the business.',
            'company' => 'Public company name, one organization per record.',
            'offer' => 'What is sold, to whom and what the customer receives.',
            'audience' => 'Describe buyer role, industry, company size and geography.',
            'advantage' => 'Why a buyer would choose this offer over their current alternative.',
            'proof' => 'Verifiable case studies, outcomes and sources. Include dates and units.',
            'market' => 'Markets served and any geographic or language constraints.',
            'contact' => 'Public contact name. Put job title in role and email in email.',
            'email' => 'One valid email address. Never infer consent.',
            'condition' => 'Current situation based on observable evidence.',
            'need' => 'Specific problem, who experiences it and supporting evidence.',
            'goal' => 'Desired outcome with timeframe and measurable target if known.',
            'strategy' => 'Recommended approach, rationale and sequence of actions.',
            'channel' => 'Recommended outreach channel and why it suits the buyer.',
            'strength' => 'What the competitor does well and evidence of customer impact.',
            'weakness' => 'Specific limitation and evidence. Mark uncertainty.',
            'gap' => 'Unmet buyer need and how our offer could address it.',
            'evidence' => 'Dated observations with source URLs, separate from assumptions.',
            'title' => 'Internal campaign name identifying audience and experiment.',
            'subject' => 'Single line email subject or ad headline, at most 250 characters.',
            'body' => 'Plain text message with a clear action, at most 10000 characters. Only use placeholders from marketing_context.',
        ];
        $fields = [];
        foreach (MarketingReview::fields(static::KIND) as $key) {
            $fields[$key] = $schema->string()->description($guidance[$key] ?? str($key)->headline()->toString());
        }
        foreach (Strategy::GROUPS[static::KIND] as $group) {
            foreach ($group as $key => $spec) {
                $type = $spec[2] ?? 'text';
                $fields[$key] = match (true) {
                    is_array($type) => $schema->string()->enum($type),
                    in_array($type, ['count', 'integer', 'insight']) => $schema->integer(),
                    in_array($type, ['rate', 'money', 'positive']) => $schema->number(),
                    $type === 'area' => $schema->string()->max(3000),
                    $type === 'text' => $schema->string()->max(250),
                    default => $schema->string()
                };
                $format = match ($type) {
                    'date' => $key === 'follow_up' ? 'YYYY-MM-DD. Pair with next_action.' : 'YYYY-MM-DD.',
                    'currency' => 'Three-letter currency code.',
                    'rate' => 'Percentage from 0.01 to 100, e.g. 20 for 20%.',
                    'integer' => 'Nonnegative whole number.',
                    'count' => 'Positive whole number.',
                    'money' => 'Nonnegative amount in business currency without symbols.',
                    'positive' => 'Positive amount in business currency without symbols.',
                    'url' => 'Full HTTP or HTTPS URL.',
                    default => '',
                };
                $fields[$key]->description(implode(' ', array_filter([$spec[0], $format, $spec[1]])));
            }
        }
        $fields['additional_fields'] = AdditionalFields::schema($schema);
        if (static::KIND !== 'campaigns') {
            $references = in_array(static::KIND, Editorial::KINDS, true);
            if (! $references) {
                $fields['website'] = $schema->string()->description('Primary public HTTP or HTTPS website URL. Put other sites in links.');
            }
            $fields['links'] = $schema->array()->max(ProfileLinks::LIMIT)->items($schema->object([
                'type' => $schema->string()->enum($references ? ProfileLinks::REFERENCES : ProfileLinks::TYPES)->required(),
                'url' => $schema->string()->max(2048)->description('Unique HTTP or HTTPS URL. Never include credentials or secret access tokens.')->required(),
                'label' => $schema->string()->max(100)->description($references ? 'Describe what this source supports or where to find the working document.' : 'Optional short plain-text label describing the purpose, brand or location, e.g. Direct booking portal or Jakarta branch. Omit when the type is enough.'),
            ])->withoutAdditionalProperties())->description($references ? 'Supporting sources, documents or assets. Supply the complete list, [] to clear or omit to preserve. Linking does not create, edit or share a document.' : 'Additional websites and social or business profiles. Replaces the entire list. Read current links first and preserve unrelated entries.');
        }
        if (static::KIND === 'prospects') {
            $fields['stage'] = $schema->string()->enum(['New', 'Researching', 'Qualified']);
        }
        if (static::KIND === 'campaigns') {
            $fields['channel'] = $schema->string()->enum(['Email', 'Ad'])->description('Delivery format of the draft.');
        }

        return [
            'record_id' => $schema->integer()->description('Existing ID for an update. Omit to create.'),
            'version' => $schema->string()->description('Required for updates. From marketing_records.'),
            'reason' => $schema->string()->description('Plain text, up to 4000 characters. State the intended outcome, why this change helps, dated evidence with source URLs, and any uncertainty.')->required(),
            'changes' => $schema->object($fields)->withoutAdditionalProperties()->required(),
        ];
    }

    public function handle(Request $request): Response
    {
        $this->check();
        $args = $request->validate(['record_id' => 'sometimes|integer|min:1', 'version' => 'sometimes|string|size:64', 'reason' => 'required|string|max:4000', 'changes' => 'required|array|min:1']);
        $review = MarketingReview::propose(static::KIND, $args);

        return $this->json(['review_id' => $review->id, 'status' => $review->status, 'subject' => $review->subject, 'fields' => array_keys($review->getAttribute('changes'))]);
    }
}
