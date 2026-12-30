<?php

namespace App\Services;

use Illuminate\Validation\Rule;

class Strategy
{
    // Each field has a label, a prompt and, where needed, a type or allowed choices.
    public const GROUPS = Editorial::GROUPS + [
        'business' => [
            'Target market & buying signals' => [
                'segment' => ['Priority segment', 'Independent hotels with 30–100 rooms'],
                'location' => ['Target geography', 'Bali and Lombok'],
                'buyer' => ['Who owns the decision?', 'General manager, supported by the revenue team'],
                'trigger_events' => ['What creates urgency?', 'Renovation, new management or rising OTA fees'],
                'must_have' => ['Minimum fit criteria', 'Enough direct traffic and an internal booking team', 'area'],
                'avoid' => ['Reasons to walk away', 'No local decision maker or a locked franchise contract', 'area'],
                'search_terms' => ['Public search terms', 'Boutique hotels Bali grand reopening', 'text'],
            ],
            'Positioning & offer design' => [
                'substitute' => ['What do buyers use instead?', 'Agency, in-house team or doing nothing'],
                'promise' => ['Measurable customer outcome', 'More direct bookings without increasing ad spend'],
                'objection' => ['Biggest objection and response', 'Switching risk — offer a phased rollout', 'area'],
                'entry_offer' => ['Low-risk first step', 'A 15-minute booking funnel review', 'area'],
            ],
            'Monthly acquisition plan' => [
                'currency' => ['Currency code', 'IDR', 'currency'],
                'revenue_goal' => ['New sales target', 'Monthly value of new contracts', 'money'],
                'deal_value' => ['Average new contract value', 'Use the same revenue basis as the target', 'positive'],
                'close_rate' => ['Qualified leads that become customers (%)', '20', 'rate'],
                'budget' => ['Acquisition budget', 'Include expected sales and marketing costs', 'money'],
                'capacity' => ['New customers you can serve', 'Monthly delivery capacity', 'integer'],
            ],
            'Your taste & preferences' => [
                'preferences' => ['What should agents do more of, less of or never?', 'One rule per line, such as: No price-led content. Prefer manufacturers over retailers. Keep titles short.', 'area'],
            ]],
        'prospects' => [
            'Qualification & supporting evidence' => [
                'segment' => ['Segment', 'Use the same label as your target campaign'],
                'source' => ['Lead source', 'Referral, event or search query'],
                'fit' => ['Customer fit', '', ['Unknown', 'Strong', 'Partial', 'Mismatch']],
                'pain' => ['Problem evidence', '', ['Unknown', 'Observed', 'Confirmed', 'No need']],
                'timing' => ['Buying window', '', ['Unknown', 'Within 30 days', '31–90 days', 'Later']],
                'funding' => ['Budget status', '', ['Unknown', 'Available', 'Pending', 'Unavailable']],
                'authority' => ['Access to buyer', '', ['Unknown', 'Decision maker', 'Influencer', 'No access']],
                'role' => ['Contact role', 'Revenue manager'],
                'trigger_event' => ['Why now?', 'Dated buying signal and source', 'area'],
                'impact' => ['Cost of the problem', 'Lost revenue, wasted hours or risk. Label estimates.', 'area'],
            ],
            'Decision process & next step' => [
                'alternative' => ['Current solution', 'Provider, contract end date or workaround'],
                'decision_process' => ['Buying process', 'Who signs, who evaluates and how they decide'],
                'objection' => ['Likely blocker', 'What might delay a decision?', 'area'],
                'angle' => ['Relevant proof or offer', 'Match a specific case study to the problem', 'area'],
                'next_action' => ['Next action', 'Ask for the current booking conversion rate'],
                'follow_up' => ['Follow-up date', '', 'date'],
            ]],
        'competitors' => [
            'Market position & funnel' => [
                'segment' => ['Audience they own', 'Buyer, industry, company size and region'],
                'positioning' => ['Core promise', 'What outcome do they lead with?'],
                'pricing' => ['Pricing and terms', 'Entry price, incentives and contract length'],
                'acquisition' => ['Acquisition channels', 'Search queries, ads, referrals and partners'],
                'proof_points' => ['Evidence behind the promise', 'Reviews, case studies and independent signals', 'area'],
                'conversion_path' => ['How they convert interest', 'Landing page → audit → consultation → quote', 'area'],
                'counter_move' => ['What to test against them', 'An underserved audience, a stronger guarantee or better proof', 'area'],
            ]],
        'campaigns' => [
            'Audience & experiment' => [
                'segment' => ['Target segment', 'Blank includes all eligible segments'],
                'objective' => ['Customer action', 'Book a consultation with the general manager'],
                'hypothesis' => ['What should change and why?', 'If we lead with lost bookings, more hotel owners will request an audit.', 'area'],
                'variant' => ['What are you testing?', 'Compare an audit offer with the previous demo offer. Keep the audience fixed.', 'area'],
                'cta' => ['Call to action', 'Request your audit'],
                'destination' => ['Landing page or tracked link', 'https://…', 'url'],
                'metric' => ['Success metric', '', ['Qualified leads', 'Meetings', 'New customers']],
                'target' => ['Target count', '5', 'count'],
                'spend_limit' => ['Campaign budget', 'Use your business currency', 'money'],
                'decision_rule' => ['When to stop or scale', 'After two weeks, expand only if at least five qualified leads cost less than the target.', 'area'],
            ]],
    ];

    public static function rules(string $page): array
    {
        $rules = [];
        foreach (self::GROUPS[$page] as $fields) {
            foreach ($fields as $key => $field) {
                $type = $field[2] ?? 'text';
                $rules[$key] = is_array($type) ? ['nullable', 'string', Rule::in($type)] : match ($type) {
                    'money' => 'nullable|numeric|min:0|max:1000000000000000',
                    'positive' => 'nullable|numeric|gt:0|max:1000000000000000',
                    'count' => 'nullable|integer|min:1|max:100000000',
                    'integer' => 'nullable|integer|min:0|max:100000000',
                    'rate' => 'nullable|numeric|between:0.01,100',
                    'currency' => 'nullable|alpha:ascii|size:3',
                    'insight' => 'nullable|integer|min:1|exists:insights,id',
                    'date' => 'nullable|date_format:Y-m-d'.($page === 'prospects' ? '|required_with:next_action' : ''),
                    'url' => 'nullable|url:http,https|max:2048',
                    'area' => 'nullable|string|max:3000',
                    default => 'nullable|string|max:250'
                };
            }
        }
        if ($page === 'prospects') {
            $rules['next_action'] .= '|required_with:follow_up';
        }

        return $rules;
    }
}
