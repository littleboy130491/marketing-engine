<?php

namespace App\Http\Controllers;

use App\Models\MarketingReview;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function decide(Request $request, MarketingReview $review)
    {
        $review->decide($request->validate(['decision' => 'required|in:approved,returned', 'changes' => 'sometimes|array', 'feedback' => 'nullable|required_if:decision,returned|string|max:3000']));

        return back()->with('success', $request->decision === 'approved' ? 'Changes approved and saved.' : 'Feedback saved for the agent.');
    }
}
