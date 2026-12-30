<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\Delivery;
use App\Models\Insight;
use App\Models\MarketingReview;
use App\Services\AdditionalFields;
use App\Services\CompanyDiscovery;
use App\Services\Editorial;
use App\Services\ProfileLinks;
use App\Services\Strategy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MarketingController extends Controller
{
    public function index(Request $request, string $page)
    {
        $business = Business::first();
        $props = ['page' => $page, 'business' => $business, 'stages' => Account::STAGES, 'strategyFields' => Strategy::GROUPS, 'linkTypes' => ProfileLinks::TYPES, 'linkLimit' => ProfileLinks::LIMIT, 'additionalTypes' => AdditionalFields::TYPES, 'additionalLimit' => AdditionalFields::LIMIT];
        $props['referenceTypes'] = ProfileLinks::REFERENCES;
        $kind = str_replace('-', '_', $page);
        if (in_array($kind, Editorial::KINDS, true)) {
            $filters = $request->validate([
                'search' => 'nullable|string|max:150',
                'status' => ['nullable', Rule::in(Editorial::STATUSES[$kind])],
                'insight_id' => 'nullable|integer|exists:insights,id',
                'show' => 'nullable|in:due,history,all',
                'edit' => 'nullable|integer|min:1',
            ]);
            $records = Editorial::query($kind, $filters + ['show' => 'in_use'])->latest('updated_at')->orderByDesc('id');
            $records = $kind === 'insights' ? $records->with('successor')->paginate(15)->through(fn (Insight $insight) => $insight->append('freshness')) : $records->paginate(15);
            $props += [
                'kind' => $kind,
                'requiredFields' => Editorial::REQUIRED[$kind],
                'statuses' => Editorial::STATUSES[$kind],
                'filters' => $filters,
                'records' => $records->withQueryString(),
                'edit' => isset($filters['edit']) ? Editorial::query($kind)->findOrFail($filters['edit']) : null,
            ];
        }
        if (in_array($page, ['content-ideas', 'reviews', 'insights'], true)) {
            if ($page === 'content-ideas' && $request->boolean('create') && isset($filters['insight_id'])) {
                $source = Editorial::query('insights')->findOrFail($filters['insight_id']);
                $props['edit'] = ['insight_id' => $source->id, 'segment' => $source->segment, 'topic' => $source->topic, 'status' => 'Backlog'];
            }
            $props['insightOptions'] = Editorial::insightOptions();
        }
        if (in_array($page, ['overview', 'insights'], true)) {
            $props['dueInsights'] = Insight::due()->count();
        }
        $prospects = Account::where('kind', 'prospects');
        if (in_array($page, ['overview', 'reviews'])) {
            $props['pendingReviews'] = MarketingReview::whereStatus('pending')->count();
        }
        if ($page === 'reviews') {
            $status = $request->validate(['status' => 'sometimes|in:pending,approved,returned,rejected'])['status'] ?? 'pending';
            $props += ['status' => $status, 'reviews' => MarketingReview::whereStatus($status)->latest('updated_at')->orderByDesc('id')->paginate(10)->withQueryString(), 'endpoint' => url('/mcp/marketing')];
        }
        if ($page === 'overview') {
            $props += ['counts' => $prospects->selectRaw('stage,count(*) as total')->groupBy('stage')->pluck('total', 'stage'),
                'eligible' => Account::eligible()->count(), 'campaignCount' => Campaign::count(),
                'actions' => Account::where('kind', 'prospects')->whereNotIn('stage', ['Won', 'Archived'])->whereNotNull('follow_up')->orderBy('follow_up')->limit(8)->get(['id', 'company', 'next_action', 'follow_up']),
                'segments' => Account::where('kind', 'prospects')->whereNotIn('stage', ['Archived'])->whereNotNull('segment')->selectRaw("segment,count(*) as total,sum(case when stage='Won' then 1 else 0 end) as wins,sum(case when stage='Qualified' then 1 else 0 end) as qualified")->groupBy('segment')->orderByDesc('total')->limit(10)->get(),
                'recent' => Account::latest('updated_at')->limit(6)->get(['id', 'company', 'stage', 'kind', 'updated_at']),
                'activity' => Delivery::selectRaw('status,count(*) as total')->groupBy('status')->pluck('total', 'status')];
        }
        if (in_array($page, ['prospects', 'competitors'])) {
            $filters = $request->validate(['q' => 'nullable|string|max:150', 'stage' => ['nullable', Rule::in([...Account::STAGES, 'Eligible'])], 'edit' => 'nullable|integer', 'segment' => 'nullable|string|max:250']);
            $query = Account::where('kind', $page);
            $props['segmentOptions'] = (clone $query)->whereNotNull('segment')->distinct()->orderBy('segment')->pluck('segment');
            if (filled($filters['segment'] ?? null)) {
                $query->where('segment', $filters['segment']);
            }
            $edit = isset($filters['edit']) ? (clone $query)->findOrFail($filters['edit']) : null;
            if ($q = $filters['q'] ?? null) {
                $query->where(fn ($b) => $b->whereLike('company', "%$q%")->orWhereLike('contact', "%$q%")->orWhereLike('email', "%$q%")->orWhereLike('website', "%$q%"));
            }
            if ($stage = $filters['stage'] ?? null) {
                $stage === 'Eligible' ? $query->eligible() : $query->where('stage', $stage);
            }
            $props += ['records' => $query->select('accounts.*')->selectSub(DB::table('suppressions')->selectRaw('1')->whereColumn('suppressions.email', 'accounts.email'), 'suppressed')->latest('updated_at')->orderByDesc('id')->paginate(20)->withQueryString(), 'filters' => $filters, 'edit' => $edit];
        }
        if ($page === 'campaigns') {
            $props += ['records' => Campaign::withCount('deliveries')->orderByRaw('case when launch_request is not null and launched_at is null then 0 else 1 end')->latest('id')->paginate(15),
                'audience' => Account::eligible()->orderBy('company')->get(Account::PREVIEW_FIELDS)->each(fn ($person) => $person->review = $person->reviewVersion($business ?? new Business)),
                'samples' => $prospects->where('stage', '!=', 'Archived')->orderBy('company')->get(['id', 'company', 'contact', 'need', 'goal', 'segment']),
                'variables' => Campaign::VARIABLES, 'live' => Campaign::enabled(), 'canSend' => $request->user()->can('marketing.send'),
                'stats' => Delivery::selectRaw('campaign_id,status,count(*) as total')->groupBy('campaign_id', 'status')->get()->groupBy('campaign_id')];
        }
        if ($page === 'performance') {
            $props += PerformanceController::props($request);
        }
        if ($page === 'discover') {
            $props += ['providers' => CompanyDiscovery::PROVIDERS, 'available' => array_keys(app(CompanyDiscovery::class)->available()), 'results' => session('results'), 'research' => session('research'),
                'requiredFields' => Editorial::REQUIRED, 'statuses' => Editorial::STATUSES, 'insightOptions' => Editorial::insightOptions()];
        }

        return Inertia::render('Marketing/Workspace', $props);
    }

    public function saveEditorial(Request $request, string $page, ?int $id = null)
    {
        $kind = str_replace('-', '_', $page);
        $data = $request->validate(Editorial::rules($kind));
        if ($id === null) {
            $data['status'] ??= Editorial::STATUSES[$kind][0];
        }
        $query = Editorial::query($kind);
        $record = $id === null ? $query->make() : $query->findOrFail($id);
        $record->fill($data)->save();

        return redirect()->route('sunrice.admin.marketing', ['page' => $page])->with('success', 'Saved.');
    }

    public function confirmInsight(Insight $insight)
    {
        $insight->confirm();

        return back()->with('success', 'Confirmed. Next check on '.$insight->review_at.'.');
    }

    public function business(Request $request)
    {
        $data = $request->validate(MarketingReview::rulesFor('business'));
        Business::unguarded(fn () => Business::updateOrCreate(['id' => 1], $data));

        return back()->with('success', 'Business profile saved.');
    }

    public function account(Request $request, ?Account $account = null)
    {
        $account ??= new Account;
        $kind = $request->input('kind');
        $request->merge(['email' => is_string($request->email) ? strtolower($request->email) : $request->email]);
        $request->validate(['kind' => ['required', 'string', Rule::in($account->exists ? [$account->kind] : ['prospects', 'competitors'])]]);
        $rules = ['kind' => 'required'] + MarketingReview::rulesFor($kind, $account);
        if ($kind === 'prospects') {
            $rules += ['consent' => 'nullable|required_with:opt_in|string|max:500', 'opt_in' => 'sometimes|accepted|required_with:consent'];
        }
        $data = $request->validate($rules);
        if ($kind === 'prospects') {
            $opt = $request->boolean('opt_in');
            if ($opt && (empty($data['email']) || DB::table('suppressions')->where('email', $data['email'])->exists())) {
                return back()->withErrors(['email' => 'Enter a valid address that has not unsubscribed.']);
            }
            unset($data['opt_in']);
            $data['consent'] = $opt ? $data['consent'] : null;
            $data['consented_at'] = $opt ? (($account->email === ($data['email'] ?? null) && $account->consent === $data['consent']) ? $account->consented_at : now()) : null;
        }
        $account->fill($data)->save();

        return redirect()->route('sunrice.admin.marketing', ['page' => $kind])->with('success', $account->company.' saved.');
    }

    public function discover(Request $request, CompanyDiscovery $discovery)
    {
        $input = $request->validate([
            'provider' => ['sometimes', 'string', Rule::in(array_keys(CompanyDiscovery::PROVIDERS))],
        ] + ($request->filled('url') ? ['url' => 'required|url:http,https|max:2048'] : ['query' => 'required|string|max:300']));
        $provider = $input['provider'] ?? array_key_first($discovery->available()) ?? 'firecrawl';

        return back()->with($discovery->run($provider, $input));
    }

    public function unsubscribe(Request $request, string $token)
    {
        $item = Delivery::whereToken($token)->firstOrFail();
        if ($request->isMethod('post')) {
            DB::table('suppressions')->insertOrIgnore(['email' => $item->email]);
        }

        return view('unsubscribe', ['done' => $request->isMethod('post')]);
    }
}
