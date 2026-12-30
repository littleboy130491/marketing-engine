<?php

namespace Tests\Feature;

use App\Jobs\SyncPerformanceSource;
use App\Models\PerformanceConnection;
use App\Models\PerformanceSource;
use App\Models\User;
use App\Services\Google;
use App\Services\Performance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Sunrice\Admin\Ai\AiToken;
use Tests\TestCase;

class GoogleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-30 03:00:00');
        config(['services.google' => ['client_id' => 'id-1', 'client_secret' => 'secret-1', 'service_account' => null, 'ads_version' => 'v26']]);
        $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('Super Admin'));
        Http::preventStrayRequests();
    }

    private function fakeGoogle(array $more = []): void
    {
        Http::fake($more + [
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-1', 'refresh_token' => 'refresh-1', 'scope' => implode(' ', Google::SCOPES), 'id_token' => 'x.'.rtrim(strtr(base64_encode('{"email":"owner@example.com"}'), '+/', '-_'), '=').'.x']),
            'oauth2.googleapis.com/revoke' => Http::response(),
            'www.googleapis.com/webmasters/v3/sites' => Http::response(['siteEntry' => [['siteUrl' => 'sc-domain:example.com', 'permissionLevel' => 'siteOwner'], ['siteUrl' => 'https://other.example/', 'permissionLevel' => 'siteUnverifiedUser']]]),
            'analyticsadmin.googleapis.com/v1beta/accountSummaries*' => Http::response(['accountSummaries' => [['displayName' => 'Acme', 'propertySummaries' => [['property' => 'properties/1', 'displayName' => 'Site']]]]]),
            'analyticsadmin.googleapis.com/v1beta/properties/1' => Http::response(['timeZone' => 'Asia/Jakarta']),
            // One row a day, two clicks each; Search Console is two days behind.
            'www.googleapis.com/webmasters/v3/sites/*/searchAnalytics/query' => function ($request) {
                $rows = [];
                for ($date = $request['startDate']; $date <= min($request['endDate'], '2026-12-28'); $date = date('Y-m-d', strtotime("$date +1 day"))) {
                    $rows[] = ['keys' => array_slice([$date, 'hotel website'], 0, count($request['dimensions'])), 'clicks' => 2, 'impressions' => 10, 'position' => 4.5];
                }

                return Http::response(['rows' => $rows]);
            },
            'googleads.googleapis.com/v26/customers:listAccessibleCustomers' => Http::response(['resourceNames' => ['customers/111', 'customers/999']]),
            'googleads.googleapis.com/v26/customers/999/*' => Http::response(['error' => ['code' => 403, 'details' => [['errors' => [['errorCode' => ['authorizationError' => 'CUSTOMER_NOT_ENABLED']]]]]]], 403),
            'googleads.googleapis.com/v26/customers/111/*' => Http::response(['results' => [['customerClient' => ['id' => '2223334444', 'descriptiveName' => 'Own ads', 'currencyCode' => 'IDR', 'timeZone' => 'Asia/Jakarta']]]]),
            // Two ad groups with the same names each day, over two pages.
            'googleads.googleapis.com/v26/customers/2223334444/*' => function ($request) {
                preg_match("/BETWEEN '(.+)' AND '(.+)'/", $request['query'], $range);
                $rows = [];
                for ($date = $range[1]; $date <= $range[2]; $date = date('Y-m-d', strtotime("$date +1 day"))) {
                    $rows[] = ['segments' => ['date' => $date, 'conversionActionName' => 'Chat'], 'campaign' => ['name' => 'Brand'], 'searchTermView' => ['searchTerm' => 'web hotel'],
                        'adGroupCriterion' => ['keyword' => ['text' => 'web hotel', 'matchType' => 'EXACT']], 'metrics' => ['costMicros' => '1500000000', 'clicks' => '2', 'impressions' => '20', 'conversions' => 0.5]];
                }

                return Http::response(['results' => $rows] + (isset($request['pageToken']) ? [] : ['nextPageToken' => 'p2']));
            },
            'analyticsdata.googleapis.com/*' => function ($request) {
                $event = in_array(['name' => 'eventName'], $request['dimensions'], true);
                $rows = [];
                foreach ($event ? ['JoinChat', 'form_submit'] : ['google / organic'] as $label) {
                    $rows[] = ['dimensionValues' => array_slice([['value' => str_replace('-', '', $request['dateRanges'][0]['endDate'])], ['value' => $label], ['value' => 'google / cpc']], 0, count($request['dimensions'])),
                        'metricValues' => array_map(fn ($metric) => ['value' => $label === 'form_submit' ? ($metric['name'] === 'keyEvents' ? '0' : '9') : '3'], $request['metrics'])];
                }

                return Http::response(['rows' => $rows]);
            },
        ]);
    }

    private function connect(): void
    {
        $url = $this->actingAs($this->admin)->post('/admin/marketing/google/connect', [], ['X-Inertia' => 'true'])->assertStatus(409)->headers->get('X-Inertia-Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $ask);
        $this->assertSame(['offline', 'consent', 'S256', url('/admin/marketing/google/callback')], [$ask['access_type'], $ask['prompt'], $ask['code_challenge_method'], $ask['redirect_uri']]);
        $this->assertStringNotContainsString('secret-1', $url);
        $this->get('/admin/marketing/google/callback?code=c&state='.$ask['state'])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function source(array $values = []): PerformanceSource
    {
        return PerformanceSource::create($values + ['service' => 'search_console', 'external_id' => 'sc-domain:example.com', 'name' => 'example.com', 'timezone' => 'America/Los_Angeles', 'active' => true]);
    }

    public function test_connect_choose_and_sync_a_year_back(): void
    {
        $this->fakeGoogle();
        $this->connect();
        $this->assertStringNotContainsString('refresh-1', DB::table('performance_connections')->value('secret'));
        $this->get('/admin/marketing/performance?choose=google')->assertOk()->assertDontSee('refresh-1')->assertDontSee('secret-1')
            ->assertViewHas('page', fn ($p) => $p['props']['connections']->google['email'] === 'owner@example.com' && array_column($p['props']['options']['google']['search_console'], 'id') === ['sc-domain:example.com']);

        $this->post('/admin/marketing/performance/google/choose', ['search_console' => 'sc-domain:not-mine.com'])->assertSessionHasErrors('search_console');
        $this->post('/admin/marketing/performance/google/choose', ['search_console' => 'sc-domain:example.com', 'analytics' => 'properties/1'])->assertSessionHasNoErrors();

        $console = PerformanceSource::where('service', 'search_console')->sole();
        $this->assertSame(['2025-10-01', '2026-12-28', null], [$console->data_from, $console->data_to, $console->error]);
        // Every day once, however the months were cut.
        $this->assertSame(454, DB::table('performance_daily')->where(['source_id' => $console->id, 'report' => 'total'])->count());
        $this->assertSame(454, DB::table('performance_daily')->where(['source_id' => $console->id, 'report' => 'total'])->distinct()->count('date'));
        $analytics = PerformanceSource::where('service', 'analytics')->sole();
        $this->assertSame(['Asia/Jakarta', '2026-12-29'], [$analytics->timezone, $analytics->data_to]);

        // Again: nothing is counted twice.
        $this->post('/admin/marketing/performance/sync')->assertSessionHasNoErrors();
        $this->assertSame(454, DB::table('performance_daily')->where(['source_id' => $console->id, 'report' => 'total'])->count());
        $this->assertSame(56, Performance::totals($console, Performance::lastDays($console))['current']['clicks']);
        $this->get('/admin/marketing/performance')->assertOk();
    }

    public function test_google_ads_through_a_manager_account(): void
    {
        $this->fakeGoogle();
        $this->connect();
        $this->get('/admin/marketing/performance?choose=google')->assertViewHas('page', fn ($p) => $p['props']['options']['google']['google_ads'][0]['name'] === 'Own ads (222-333-4444)' && $p['props']['options']['google']['errors'] === []);
        $this->post('/admin/marketing/performance/google/choose', ['google_ads' => '2223334444'])->assertSessionHasNoErrors();
        $ads = PerformanceSource::sole();
        $this->assertSame(['111', 'IDR', 'Asia/Jakarta', '2025-10-01', '2026-12-29', null], [$ads->manager_id, $ads->currency, $ads->timezone, $ads->data_from, $ads->data_to, $ads->error]);
        $this->assertSame(455, DB::table('performance_daily')->where('report', 'search_term')->count());

        $period = ['from' => '2026-12-01', 'to' => '2026-12-10'];
        $this->assertEquals(['cost' => 30000, 'clicks' => 40, 'impressions' => 400, 'conversions' => 10, 'ctr_percent' => 10, 'cost_per_click' => 750, 'cost_per_conversion' => 3000], Performance::totals($ads, $period)['current']);
        $this->assertSame('web hotel (exact)', Performance::rows($ads, 'keyword', $period)[0]['label']);
        $this->assertEquals(['conversions' => 10], Performance::rows($ads, 'conversion', $period)[0]['current']);
        $this->get('/admin/marketing/performance')->assertOk();
        // Only ever reads.
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'googleads') && ! preg_match('#(:listAccessibleCustomers|/googleAds:search)$#', $request->url()));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'customers/2223334444/') && $request->hasHeader('login-customer-id', '111'));
    }

    public function test_a_retired_ads_version_is_explained(): void
    {
        $this->fakeGoogle(['googleads.googleapis.com/*' => Http::response(['error' => ['code' => 400, 'details' => [['errors' => [['errorCode' => ['requestError' => 'UNSUPPORTED_VERSION']]]]]]], 400)]);
        PerformanceConnection::replace('google', ['type' => 'oauth', 'secret' => 'r']);
        $source = $this->source(['service' => 'google_ads', 'external_id' => '2223334444', 'timezone' => 'Asia/Jakarta']);
        SyncPerformanceSource::dispatch($source->id);
        $this->assertStringContainsString('GOOGLE_ADS_API_VERSION', $source->fresh()->error);
    }

    public function test_every_event_is_kept_with_where_it_came_from(): void
    {
        $this->fakeGoogle();
        $this->connect();
        $this->post('/admin/marketing/performance/google/choose', ['analytics' => 'properties/1'])->assertSessionHasNoErrors();
        $source = PerformanceSource::sole();
        $last = ['from' => '2026-12-29', 'to' => '2026-12-29'];
        $this->assertSame([['label' => 'form_submit', 'current' => ['events' => 9, 'key_events' => 0.0]], ['label' => 'JoinChat', 'current' => ['events' => 3, 'key_events' => 3.0]]], Performance::rows($source, 'event', $last));
        $this->assertSame([['label' => 'google / cpc', 'current' => ['events' => 9, 'key_events' => 0.0]]], Performance::rows($source, 'event_source', $last, event: 'form_submit'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'analyticsdata') && count($request['dimensions']) === 3 && in_array('page_view', $request['dimensionFilter']['notExpression']['filter']['inListFilter']['values'], true));

        // The page opens with the key event, and any other can be chosen. One that is gone falls back.
        $events = fn (string $query) => data_get($this->get('/admin/marketing/performance?'.$query)->assertOk()->viewData('page'), 'props.sources.0.events');
        $this->assertSame('JoinChat', $events('')['chosen']['label']);
        $this->assertSame(['form_submit', 9], [$events('range=7&event=form_submit')['chosen']['label'], $events('range=7&event=form_submit')['chosen']['current']['events']]);
        $this->assertSame('JoinChat', $events('event=gone')['chosen']['label']);
    }

    public function test_the_page_shows_any_period(): void
    {
        $source = $this->source(['data_from' => '2026-10-15', 'data_to' => '2026-12-28']);
        for ($day = strtotime('2026-10-15'); $day <= strtotime('2026-12-28'); $day += 86400) {
            DB::table('performance_daily')->insert(['source_id' => $source->id, 'report' => 'total', 'date' => gmdate('Y-m-d', $day), 'clicks' => 1, 'impressions' => 10, 'position' => 2]);
        }
        $view = fn (string $query) => data_get($this->actingAs($this->admin)->get('/admin/marketing/performance?'.$query)->assertOk()->viewData('page'), 'props.sources.0');
        $dates = fn (?array $period) => $period ? implode(' ', $period) : null;

        $this->assertSame(['2026-12-22 2026-12-28', '2026-12-15 2026-12-21'], [$dates($view('range=7')['period']), $dates($view('range=7')['before'])]);
        // This month so far, against the same days of last month.
        $this->assertSame(['2026-12-01 2026-12-28', '2026-11-01 2026-11-28'], [$dates($view('range=month')['period']), $dates($view('range=month')['before'])]);
        $november = $view('range=last_month');
        $this->assertSame(['2026-11-01 2026-11-30', null, true, 30], [$dates($november['period']), $dates($november['before']), $november['no_comparison'], $november['totals']['current']['clicks']]);
        $custom = $view('range=custom&from=2026-12-24&to=2027-01-05');
        $this->assertSame(['2026-12-24 2026-12-28', 5, 5], [$dates($custom['period']), $custom['totals']['current']['clicks'], count($custom['trend']['now'])]);
        $this->assertArrayNotHasKey('totals', $view('range=custom&from=2025-01-01&to=2025-02-01'));
        // A long period comes in whole weeks: the cut ones at the edges are left out.
        $source->update(['data_from' => '2026-06-01']);
        $long = $view('range=365')['trend'];
        $this->assertSame(['week', '2026-06-01', [7]], [$long['interval'], $long['now'][0]['start'], array_values(array_unique(array_column($long['now'], 'days')))]);
        $this->assertSame('2026-12-21', end($long['now'])['start']);
        $this->assertNull($view('range=7&compare=none')['before']);
        foreach (['range=custom&from=2026-12-24', 'range=custom&from=2026-12-24&to=2026-12-01', 'range=x&compare[]=1&order=9&event[]=2', 'range=custom&from=2026-99-99&to=2026-99-99'] as $odd) {
            $this->assertSame('2026-12-01 2026-12-28', $dates($view($odd)['period']), $odd);
        }
    }

    public function test_a_forged_or_refused_sign_in_changes_nothing(): void
    {
        $this->fakeGoogle();
        $this->actingAs($this->admin)->get('/admin/marketing/google/callback?code=c&state=x')->assertSessionHasErrors('google');
        $this->post('/admin/marketing/google/connect', [], ['X-Inertia' => 'true']);
        $this->get('/admin/marketing/google/callback?code=c&state=x')->assertSessionHasErrors('google');
        $this->post('/admin/marketing/google/connect', [], ['X-Inertia' => 'true']);
        $this->get('/admin/marketing/google/callback?error=access_denied&state='.session('marketing.google')['state'])->assertSessionHasErrors('google');
        $this->assertDatabaseCount('performance_connections', 0);
        Http::assertNothingSent();
    }

    public function test_only_people_who_may_connect(): void
    {
        $manager = User::factory()->create();
        foreach (['sunrice.access', 'marketing.manage'] as $permission) {
            $manager->givePermissionTo(Permission::findOrCreate($permission));
        }
        Permission::findOrCreate('marketing.connect');
        PerformanceConnection::replace('google', ['type' => 'oauth', 'secret' => 'r']);
        $this->actingAs($manager)->get('/admin/marketing/performance')->assertOk()->assertViewHas('page', fn ($p) => ! isset($p['props']['options']) && $p['props']['redirectUri'] === null);
        foreach (['google/connect', 'google/service-account', 'meta/connect', 'performance/google/choose', 'performance/meta/choose', 'performance/sync', 'performance/google/disconnect'] as $path) {
            $this->post('/admin/marketing/'.$path)->assertForbidden();
        }
        $this->get('/admin/marketing/google/callback?code=c&state=x')->assertForbidden();
    }

    public function test_a_withdrawn_connection_is_reported_and_keeps_the_figures(): void
    {
        $this->fakeGoogle(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);
        PerformanceConnection::replace('google', ['type' => 'oauth', 'secret' => 'old']);
        $source = $this->source(['data_from' => '2026-12-01', 'data_to' => '2026-12-20']);
        DB::table('performance_daily')->insert(['source_id' => $source->id, 'report' => 'total', 'date' => '2026-12-20', 'clicks' => 5, 'impressions' => 9, 'position' => 1]);
        SyncPerformanceSource::dispatch($source->id);
        $this->assertStringContainsString('Connect again', $source->fresh()->error);
        $this->assertStringContainsString('Connect again', PerformanceConnection::sole()->error);
        $this->assertDatabaseCount('performance_daily', 1);
        $this->actingAs($this->admin)->get('/admin/marketing/performance')->assertOk();
    }

    public function test_days_missed_by_failed_syncs_are_read_later(): void
    {
        Queue::fake();
        $this->fakeGoogle();
        PerformanceConnection::replace('google', ['type' => 'oauth', 'secret' => 'r']);
        $source = $this->source(['data_from' => '2025-10-01', 'data_to' => '2026-10-15']);
        (new SyncPerformanceSource($source->id))->handle();
        $this->assertSame(75, DB::table('performance_daily')->where('report', 'total')->count()); // 15 October to 28 December
        $this->assertSame('2026-12-28', $source->fresh()->data_to);
    }

    public function test_disconnect_keeps_or_deletes(): void
    {
        $this->fakeGoogle();
        foreach ([false, true] as $erase) {
            PerformanceConnection::replace('google', ['type' => 'oauth', 'secret' => 'r']);
            $source = PerformanceSource::first() ?? $this->source();
            DB::table('performance_daily')->insert(['source_id' => $source->id, 'report' => 'total', 'date' => '2026-12-20', 'clicks' => 5]);
            $this->actingAs($this->admin)->post('/admin/marketing/performance/google/disconnect', ['erase' => $erase])->assertSessionHasNoErrors();
            $this->assertDatabaseCount('performance_connections', 0);
            $this->assertSame($erase ? 0 : 1, DB::table('performance_daily')->count());
        }
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/revoke') && $request['token'] === 'r');
    }

    public function test_agents_compare_periods_and_see_gaps(): void
    {
        $source = $this->source(['data_from' => '2026-10-01', 'data_to' => '2026-12-28']);
        foreach (['2026-10-10' => 4, '2026-11-10' => 10, '2026-12-10' => 6] as $date => $clicks) {
            foreach (['total' => '', 'query' => '100% hotel'] as $report => $label) {
                DB::table('performance_daily')->insert(['source_id' => $source->id, 'report' => $report, 'date' => $date, 'label' => $label, 'clicks' => $clicks, 'impressions' => $clicks * 10, 'position' => 3]);
            }
        }
        $agent = User::factory()->create();
        foreach (['sunrice.access', 'sunrice.ai.connect', 'marketing.agent'] as $permission) {
            $agent->givePermissionTo(Permission::findOrCreate($permission));
        }
        [, $token] = AiToken::issue($agent->id, 'Test agent');
        $call = function (array $arguments, string $tool = 'marketing_performance') use ($token) {
            $result = $this->postJson('/mcp/marketing', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $tool, 'arguments' => $arguments]], ['Authorization' => 'Bearer '.$token])->assertOk()->json('result');

            return $result['isError'] ? $result['content'][0]['text'] : json_decode($result['content'][0]['text'], true);
        };
        // A whole month is compared with the whole month before.
        $november = $call(['source' => 'search_console', 'from' => '2026-11-01', 'to' => '2026-11-30']);
        $this->assertSame(['2026-10-01', '2026-10-31'], array_values($november['compared_with']));
        $this->assertEquals([10, 4, 6, 150], [$november['current']['clicks'], $november['previous']['clicks'], $november['change'], $november['change_percent']]);
        $december = $call(['source' => 'search_console', 'report' => 'query', 'from' => '2026-12-01', 'to' => '2026-12-28', 'contains' => '100%', 'order' => 'falling']);
        $this->assertSame(-4, $december['rows'][0]['change']);
        // What isn't there is said, not shown as zero.
        $gap = $call(['source' => 'search_console', 'from' => '2026-09-01', 'to' => '2026-10-31']);
        $this->assertStringContainsString('not fully covered', implode(' ', $gap['notes']));
        $this->assertArrayNotHasKey('previous', $gap);
        $this->assertSame(['2026-10', '2026-11', '2026-12'], array_column($call(['source' => 'search_console', 'from' => '2026-10-01', 'to' => '2026-12-28', 'trend' => 'month'])['trend'], 'start'));
        $this->assertStringContainsString('not available', $call(['source' => 'search_console', 'report' => 'landing']));
        $this->assertStringContainsString('no data yet', $call(['source' => 'analytics']));
        $this->assertStringContainsString('not available', $call(['source' => 'search_console', 'metric' => 'cost']));

        // One event: how often, from where, and over time with the empty days as zero.
        $web = $this->source(['service' => 'analytics', 'external_id' => 'p', 'data_from' => '2026-10-01', 'data_to' => '2026-12-28']);
        foreach (['2026-12-01' => 4, '2026-12-03' => 6] as $date => $count) {
            DB::table('performance_daily')->insert(['source_id' => $web->id, 'report' => 'event', 'date' => $date, 'label' => 'form_submit', 'events' => $count, 'key_events' => 0]);
            DB::table('performance_daily')->insert(['source_id' => $web->id, 'report' => 'event_source', 'date' => $date, 'label' => 'form_submit', 'detail' => 'google / cpc', 'events' => $count, 'key_events' => 0]);
        }
        $december = ['source' => 'analytics', 'from' => '2026-12-01', 'to' => '2026-12-03'];
        $this->assertSame(['form_submit', 10], [$call($december + ['report' => 'event'])['rows'][0]['label'], $call($december + ['report' => 'event'])['rows'][0]['current']['events']]);
        $this->assertSame('google / cpc', $call($december + ['report' => 'event_source', 'event' => 'form_submit'])['rows'][0]['label']);
        $this->assertSame([4, 0, 6], array_column($call($december + ['report' => 'event', 'label' => 'form_submit', 'trend' => 'day'])['trend'], 'events'));
        $this->assertSame([4, 0, 6], array_column($call($december + ['report' => 'event_source', 'event' => 'form_submit', 'label' => 'google / cpc', 'trend' => 'day'])['trend'], 'events'));
        $this->assertStringContainsString('needs event', $call($december + ['report' => 'event_source']));
        $this->assertStringContainsString('every visit', $call($december + ['report' => 'event_page', 'event' => 'page_view']));
        $this->assertStringContainsString('needs label', $call($december + ['report' => 'event', 'trend' => 'day']));
        $ads = $this->source(['service' => 'google_ads', 'external_id' => '1', 'currency' => 'IDR', 'data_from' => '2026-10-01', 'data_to' => '2026-12-28']);
        foreach (['Brand' => [100, 1], 'Generic' => [50, 9]] as $campaign => [$cost, $conversions]) {
            DB::table('performance_daily')->insert(['source_id' => $ads->id, 'report' => 'campaign', 'date' => '2026-12-10', 'label' => $campaign, 'cost' => $cost, 'clicks' => 5, 'impressions' => 50, 'conversions' => $conversions]);
        }
        $campaigns = ['source' => 'google_ads', 'report' => 'campaign', 'compare' => 'none'];
        $this->assertSame(['Brand', 'Generic'], array_column($call($campaigns)['rows'], 'label'));
        $answer = $call($campaigns + ['metric' => 'conversions']);
        $this->assertSame(['Generic', 'Brand'], array_column($answer['rows'], 'label'));
        $this->assertSame('IDR', $answer['currency']);
        $this->assertStringContainsString('still incomplete', implode(' ', $answer['notes']));
        $this->assertSame('example.com', $call([], 'marketing_context')['performance']['sources'][0]['name']);
        Http::assertNothingSent();
    }
}
