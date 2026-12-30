<?php

namespace App\Mcp;

use App\Models\MarketingReview;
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
        $fields = [];
        foreach (MarketingReview::fields(static::KIND) as $key) {
            $fields[$key] = $schema->string()->description(str($key)->headline()->toString());
        }
        foreach (Strategy::GROUPS[static::KIND] as $group) {
            foreach ($group as $key => $spec) {
                $type = $spec[2] ?? 'text';
                $fields[$key] = match (true) {
                    is_array($type) => $schema->string()->enum($type),
                    in_array($type, ['count', 'integer']) => $schema->integer(),
                    in_array($type, ['rate', 'money', 'positive']) => $schema->number(),
                    default => $schema->string()
                };
                $fields[$key]->description($spec[0].($type === 'date' ? ' (YYYY-MM-DD)' : ''));
            }
        }
        if (static::KIND !== 'campaigns') {
            $fields['website'] = $schema->string()->description('Primary website URL.');
            $fields['links'] = $schema->array()->max(ProfileLinks::LIMIT)->items($schema->object([
                'type' => $schema->string()->enum(ProfileLinks::TYPES)->required(),
                'url' => $schema->string()->description('Unique public HTTP or HTTPS address')->required(),
                'label' => $schema->string()->description('Optional brand, location or purpose'),
            ])->withoutAdditionalProperties())->description('Additional websites and social or business profiles. Replaces the entire list. Read current links first and preserve unrelated entries.');
        }
        if (static::KIND === 'prospects') {
            $fields['stage'] = $schema->string()->enum(['New', 'Researching', 'Qualified']);
        }
        if (static::KIND === 'campaigns') {
            $fields['channel'] = $schema->string()->enum(['Email', 'Ad']);
        }

        return [
            'record_id' => $schema->integer()->description('Existing ID for an update. Omit to create.'),
            'version' => $schema->string()->description('Required for updates. From marketing_records.'),
            'reason' => $schema->string()->description('Explain the recommendation, evidence, source URLs and uncertainties.')->required(),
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
