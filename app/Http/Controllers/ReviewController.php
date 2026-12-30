<?php

namespace App\Http\Controllers;

use App\Models\MarketingReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function reopen(MarketingReview $review)
    {
        $review->reopen();

        return back()->with('success', 'Moved back to pending.');
    }

    public function decide(Request $request, MarketingReview $review)
    {
        $review->decide($request->validate(['decision' => 'required|in:approved,returned,rejected', 'changes' => 'sometimes|array', 'feedback' => 'nullable|required_if:decision,returned|string|max:3000']));

        return back()->with('success', ['approved' => 'Changes approved and saved.', 'returned' => 'Sent back to the agent.', 'rejected' => 'Proposal rejected. Nothing was saved.'][$request->decision]);
    }
}
