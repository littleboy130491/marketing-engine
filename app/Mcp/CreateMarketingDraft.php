<?php

namespace App\Mcp;

use App\Models\Campaign;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Illuminate\Support\Facades\Gate;

#[Description('Create an email or ad draft for human review. No sending or publishing. Use marketing_context for supported placeholders like {company}.')]
class CreateMarketingDraft extends MarketingTool
{
    protected string $name = 'create_marketing_draft';

    public function schema(JsonSchema $schema): array
    {
        return ['title' => $schema->string()->required(), 'channel' => $schema->string()->enum(['Email', 'Ad'])->required(), 'subject' => $schema->string()->description('Email subject or ad headline')->required(), 'body' => $schema->string()->required()];
    }

    public function handle(Request $request): Response
    {
        Gate::authorize('marketing.manage');
        $draft = Campaign::create($request->validate(Campaign::draftRules()));

        return $this->json(['draft_id' => $draft->id, 'title' => $draft->title]);
    }
}
