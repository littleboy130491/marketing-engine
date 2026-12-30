<?php

namespace App\Mcp;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Read the marketing agent guide and examples. Optionally provide a tool name to get its live description and input schema.')]
class MarketingDocs extends MarketingTool
{
    protected string $name = 'marketing_docs';

    public function schema(JsonSchema $schema): array
    {
        return ['tool' => $schema->string()->description('Exact marketing tool name, e.g. propose_insight. Omit for the complete guide.')];
    }

    public function handle(Request $request): Response
    {
        $this->check();
        $args = $request->validate(['tool' => 'sometimes|string|max:80']);
        if (! isset($args['tool'])) {
            return $this->json(['guide' => MarketingGuide::markdown()]);
        }
        foreach (MarketingServer::TOOLS as $class) {
            $tool = app($class);
            if ($tool->name() === $args['tool']) {
                return $this->json($tool->toArray());
            }
        }

        return Response::error('Unknown marketing tool. Call marketing_docs without arguments for the guide.');
    }
}
