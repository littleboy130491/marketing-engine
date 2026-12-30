<?php

namespace App\Http\Controllers;

use App\Jobs\SendOutreach;
use App\Models\Account;
use App\Models\Business;
use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CampaignController extends Controller
{
    public function save(Request $request, ?Campaign $campaign = null)
    {
        $data = $request->validate(Campaign::draftRules());
        if ($campaign) {
            // Query updates bypass Eloquent's JSON casts.
            if (isset($data['additional_fields'])) {
                $data['additional_fields'] = json_encode($data['additional_fields'], JSON_THROW_ON_ERROR);
            }
            if (! Campaign::whereKey($campaign)->whereNull('launched_at')->update($data)) {
                return back()->withErrors(['title' => 'This campaign has already launched.']);
            }
        } else {
            Campaign::create($data);
        }

        return back()->with('success', 'Draft saved.');
    }

    public function outcomes(Request $request, Campaign $campaign)
    {
        $data = $request->validate(['spend' => 'required|numeric|min:0|max:1000000000000000', 'Qualified leads' => 'required|integer|min:0|max:100000000', 'Meetings' => 'required|integer|min:0|max:100000000', 'New customers' => 'required|integer|min:0|max:100000000', 'learning' => 'nullable|string|max:2000', 'as_of' => 'required|date_format:Y-m-d']);
        $campaign->update(['outcomes' => $data]);

        return back()->with('success', 'Campaign results saved.');
    }

    public function declineLaunch(Campaign $campaign)
    {
        Campaign::whereKey($campaign)->whereNull('launched_at')->update(['launch_request' => null]);

        return back()->with('success', 'Request declined. Nothing was sent.');
    }

    public function launch(Request $request, Campaign $campaign)
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:500', 'ids.*' => 'integer|distinct', 'confirm' => 'accepted', 'version' => 'required|string', 'reviews' => 'required|array|max:500', 'reviews.*' => 'string|size:64']);
        if (! Campaign::enabled()) {
            return back()->withErrors(['launch' => 'Live SMTP is disabled.']);
        }
        DB::transaction(function () use ($campaign, $data) {
            $draft = Campaign::lockForUpdate()->findOrFail($campaign->id);
            if ($draft->channel !== 'Email' || $draft->launched_at || $draft->version !== $data['version']) {
                throw ValidationException::withMessages(['launch' => 'Campaign changed or already launched. Refresh and review again.']);
            }
            $people = Account::eligible()->whereKey($data['ids'])->lockForUpdate()->get();
            if ($people->count() !== count($data['ids'])) {
                throw ValidationException::withMessages(['launch' => 'Audience changed. Review selected prospects again.']);
            }
            $business = Business::lockForUpdate()->first() ?? new Business;
            $draft->update(['launched_at' => now()]);
            foreach ($people as $person) {
                if (filled($draft->segment) && $person->segment !== $draft->segment) {
                    throw ValidationException::withMessages(['launch' => 'Recipient outside the selected segment.']);
                }
                if (($data['reviews'][$person->id] ?? null) !== $person->reviewVersion($business)) {
                    throw ValidationException::withMessages(['launch' => 'The business profile or a selected prospect changed. Refresh and review again.']);
                }
                $item = $draft->deliveries()->create($draft->renderFor($person, $business) + ['account_id' => $person->id, 'email' => $person->email, 'token' => Str::random(60)]);
                // The default database queue participates in the launch transaction.
                if (config('queue.default') === 'database' && ! config('queue.connections.database.connection')) {
                    SendOutreach::dispatch($item->id)->beforeCommit();
                } else {
                    SendOutreach::dispatch($item->id)->afterCommit();
                }
            }
        });

        return back()->with('success', 'Campaign queued.');
    }
}
