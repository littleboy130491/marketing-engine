<?php

namespace App\Mcp;

use App\Models\MarketingReview;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
#[Description('Check pending, approved, returned or rejected work. Supply review_id for field changes, human edits and feedback. Read returned reviews before submitting corrections. Rejected means no: never propose it again unless the user asks.')]
class MarketingReviews extends MarketingTool
{
    protected string $name = 'marketing_reviews';

    public function schema(JsonSchema $schema): array
    {
        return ['status' => $schema->string()->enum(['pending', 'approved', 'returned', 'rejected']), 'review_id' => $schema->integer(), 'page' => $schema->integer()];
    }

    public function handle(Request $request): Response
    {
        $this->check();
        $a = $request->validate(['status' => 'sometimes|in:pending,approved,returned,rejected', 'review_id' => 'sometimes|integer|min:1', 'page' => 'sometimes|integer|min:1']);
        if (isset($a['review_id'])) {
            $review = MarketingReview::find($a['review_id']);

            return $review ? $this->json($review) : Response::error('Review not found.');
        }
        $page = MarketingReview::whereStatus($a['status'] ?? 'pending')->latest('updated_at')->orderByDesc('id')->paginate(20, ['id', 'kind', 'record_id', 'subject', 'status', 'feedback', 'updated_at'], 'page', $a['page'] ?? 1);

        return $this->json(['reviews' => $page->items(), 'total' => $page->total(), 'pages' => $page->lastPage()]);
    }
}
