<?php

namespace Tests\Feature;

use App\Models\PerformanceConnection;
use App\Models\PerformancePost;
use App\Models\PerformanceSource;
use App\Models\User;
use App\Services\Performance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Sunrice\Admin\Ai\AiToken;
use Tests\TestCase;

/** The answers are written after Meta's reference for v27.0. */
class MetaTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'EAAsystemusertokenEAAsystemusertokenEAAsystemusertoken';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-30 03:00:00');
        $this->admin = User::factory()->create()->assignRole(Role::findOrCreate('Super Admin'));
        Http::preventStrayRequests();
    }

    private static function no(int $code, int $status = 400)
    {
        return Http::response(['error' => ['message' => 'secret detail', 'code' => $code]], $status);
    }

    private function fakeMeta(array $more = [], array $permissions = ['ads_read', 'pages_show_list', 'pages_read_engagement', 'read_insights', 'instagram_basic', 'instagram_manage_insights']): void
    {
        $api = 'graph.facebook.com/v27.0/';
        $ads = function ($request) {
            $range = json_decode($request['time_range'], true);
            $rows = [];
            for ($date = $range['since']; $date <= $range['until']; $date = date('Y-m-d', strtotime("$date +1 day"))) {
                $row = ['date_start' => $date, 'spend' => '1000.5', 'impressions' => '200', 'inline_link_clicks' => '10'];
                $rows[] = $row + match ($request['level']) {
                    'account' => ['actions' => [['action_type' => 'link_click', 'value' => '10'], ['action_type' => 'lead', 'value' => '2']]],
                    'campaign' => ['campaign_name' => 'Leads', 'results' => [['indicator' => 'actions:lead', 'values' => [['value' => '2', 'attribution_windows' => ['default']]]]]],
                    'ad' => ['campaign_name' => 'Leads', 'ad_name' => 'Video', 'results' => [['indicator' => 'actions:lead']]], // no value when there were none
                };
            }
            // Two pages. The ready-made address of the second holds the token.
            $half = intdiv(count($rows), 2);

            return Http::response(isset($request['after']) ? ['data' => array_slice($rows, $half)] : ['data' => array_slice($rows, 0, $half), 'paging' => ['cursors' => ['after' => 'c2'], 'next' => 'https://graph.facebook.com/next?access_token=x']]);
        };
        Http::fake($more + [
            $api.'me?*' => Http::response(['id' => '1', 'name' => 'Marketing Engine']),
            $api.'me/permissions*' => Http::response(['data' => array_map(fn ($name) => ['permission' => $name, 'status' => 'granted'], $permissions)]),
            $api.'debug_token*' => Http::response(['data' => ['expires_at' => 0]]),
            $api.'me/adaccounts*' => Http::response(['data' => [['id' => 'act_77', 'account_id' => '77', 'name' => 'Own ads', 'currency' => 'IDR', 'timezone_name' => 'Asia/Jakarta']]]),
            $api.'me/accounts*' => Http::response(['data' => [['id' => '55', 'name' => 'Acme', 'instagram_business_account' => ['id' => '66', 'username' => 'acme']], ['id' => '56', 'name' => 'Without Instagram']]]),
            $api.'act_77/insights*' => $ads,
            $api.'55?*' => Http::response(['access_token' => 'page-token']),
            $api.'55/insights*' => function ($request) {
                // Meta dropped one name: it refuses the whole list.
                if (str_contains($request['metric'], 'page_views_total')) {
                    return self::no(100);
                }

                return Http::response(['data' => array_map(function ($name) use ($request) {
                    $values = [];
                    for ($date = $request['since']; $date < $request['until']; $date = date('Y-m-d', strtotime("$date +1 day"))) {
                        // Stamped with the midnight in California that ends the day.
                        $values[] = ['value' => $name === 'page_follows' ? 500 + (int) substr($date, 8) : 7, 'end_time' => date('Y-m-d', strtotime("$date +1 day")).'T08:00:00+0000'];
                    }

                    return ['name' => $name, 'period' => 'day', 'values' => $values];
                }, explode(',', $request['metric']))]);
            },
            $api.'55/published_posts*' => Http::response(['data' => [['id' => '55_1', 'message' => 'Hello', 'created_time' => '2026-12-20T10:00:00+0000', 'permalink_url' => 'https://www.facebook.com/55/posts/1', 'status_type' => 'added_photos', 'shares' => ['count' => 3]]]]),
            $api.'55_1/insights*' => Http::response(['data' => [
                ['name' => 'post_media_view', 'values' => [['value' => 90]]], ['name' => 'post_total_media_view_unique', 'values' => [['value' => 60]]], ['name' => 'post_clicks', 'values' => [['value' => 4]]],
                ['name' => 'post_reactions_by_type_total', 'values' => [['value' => ['like' => 5, 'love' => 1]]]], ['name' => 'post_activity_by_action_type', 'values' => [['value' => ['like' => 6, 'comment' => 2, 'share' => 3]]]],
            ]]),
            $api.'66/insights*' => fn ($request) => Http::response(['data' => collect(explode(',', $request['metric']))->reject(fn ($name) => $name === 'active_follower_count' && $request['since'] < strtotime('2026-07-07'))
                ->map(fn ($name) => ['name' => $name, 'period' => 'day', 'total_value' => ['value' => $name === 'active_follower_count' ? 1200 : 5]])->values()->all()]),
            $api.'66/media*' => Http::response(['data' => [
                ['id' => '901', 'caption' => 'New reel', 'media_type' => 'VIDEO', 'media_product_type' => 'REELS', 'permalink' => 'https://www.instagram.com/reel/1', 'timestamp' => '2026-12-28T10:00:00+0000', 'like_count' => 11, 'comments_count' => 2],
                ['id' => '902', 'media_type' => 'IMAGE', 'media_product_type' => 'FEED', 'permalink' => 'https://www.instagram.com/p/2', 'timestamp' => '2026-03-01T10:00:00+0000', 'like_count' => 3, 'comments_count' => 0],
                ['id' => '903', 'media_type' => 'IMAGE', 'timestamp' => '2024-01-01T10:00:00+0000'],
            ]]),
            $api.'901/insights*' => Http::response(['data' => array_map(fn ($name) => ['name' => $name, 'values' => [['value' => 40]]], ['views', 'reach', 'total_interactions', 'shares', 'saved'])]),
            // From before the account was a business account.
            $api.'902/insights*' => self::no(100),
        ]);
    }

    private function connect(): void
    {
        $this->actingAs($this->admin)->post('/admin/marketing/meta/connect', ['token' => ' '.self::TOKEN."\n"])->assertRedirectContains('choose=meta')->assertSessionHasNoErrors();
    }

    private function choose(array $what): void
    {
        $this->post('/admin/marketing/performance/meta/choose', $what)->assertSessionHasNoErrors();
    }

    public function test_the_token_is_checked_and_hidden(): void
    {
        $this->fakeMeta();
        $this->actingAs($this->admin)->post('/admin/marketing/meta/connect', ['token' => 'short'])->assertSessionHasErrors('token');
        $this->post('/admin/marketing/meta/connect', ['token' => ['x']])->assertSessionHasErrors('token');
        Http::assertNothingSent();
        $this->connect();
        $this->assertStringNotContainsString(self::TOKEN, DB::table('performance_connections')->value('secret'));
        $page = $this->get('/admin/marketing/performance?choose=meta')->assertOk()->assertDontSee(self::TOKEN);
        $page->assertViewHas('page', fn ($p) => $p['props']['options']['meta']['instagram'] === [['id' => '66', 'name' => '@acme', 'timezone' => 'America/Los_Angeles']]
            && $p['props']['connections']->meta['missing'] === null && $p['props']['connections']->meta['expires_on'] === null);
        // Only ever reads, and the token stays out of addresses except where Meta wants it.
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET' || (str_contains($request->url(), self::TOKEN) && ! str_contains($request->url(), 'debug_token')));
    }

    public function test_a_refused_or_useless_token_changes_nothing(): void
    {
        $this->fakeMeta(['graph.facebook.com/v27.0/me?*' => self::no(190)]);
        $this->actingAs($this->admin)->post('/admin/marketing/meta/connect', ['token' => self::TOKEN])->assertSessionHasErrors('meta');
        $this->assertStringNotContainsString('secret detail', session('errors')->first('meta'));
        $this->assertDatabaseCount('performance_connections', 0);

        // A mistyped new token leaves the working one alone.
        PerformanceConnection::replace('meta', ['type' => 'token', 'secret' => 'works']);
        $this->post('/admin/marketing/meta/connect', ['token' => self::TOKEN])->assertSessionHasErrors('meta');
        $this->assertSame([null, 'works'], [PerformanceConnection::for('meta')->error, PerformanceConnection::for('meta')->secret]);
    }

    public function test_a_token_without_any_use_is_refused(): void
    {
        $this->fakeMeta(permissions: ['public_profile']);
        $this->actingAs($this->admin)->post('/admin/marketing/meta/connect', ['token' => self::TOKEN])->assertSessionHasErrors('meta');
        $this->assertDatabaseCount('performance_connections', 0);
    }

    public function test_missing_permissions_and_expiry_are_shown(): void
    {
        $this->fakeMeta(['graph.facebook.com/v27.0/debug_token*' => Http::response(['data' => ['expires_at' => strtotime('2027-02-28')]])], ['ads_read']);
        $this->connect();
        $connection = PerformanceConnection::for('meta');
        $this->assertSame('2027-02-28', $connection->expires_on);
        $this->assertStringContainsString('instagram_basic', $connection->missing);
    }

    public function test_ads(): void
    {
        $this->fakeMeta();
        $this->connect();
        $this->choose(['meta_ads' => '77']);
        $ads = PerformanceSource::sole();
        $this->assertSame(['IDR', 'Asia/Jakarta', '2025-10-01', '2026-12-29', null], [$ads->currency, $ads->timezone, $ads->data_from, $ads->data_to, $ads->error]);
        $this->assertSame(455, DB::table('performance_daily')->where('report', 'campaign')->distinct()->count('date'));
        $period = ['from' => '2026-12-01', 'to' => '2026-12-10'];
        $this->assertEquals(['cost' => 10005, 'clicks' => 100, 'impressions' => 2000, 'conversions' => 20, 'ctr_percent' => 5, 'cost_per_click' => 100.05, 'cost_per_conversion' => 500.25], Performance::totals($ads, $period)['current']);
        $this->assertSame(['label' => 'lead', 'current' => ['conversions' => 20.0]], Performance::rows($ads, 'result', $period)[0]);
        $this->assertSame('Video (Leads)', Performance::rows($ads, 'ad', $period)[0]['label']);
        $this->assertSame(['link_click', 'lead'], array_column(Performance::rows($ads, 'action', $period), 'label'));
        $this->get('/admin/marketing/performance')->assertOk();
    }

    public function test_instagram(): void
    {
        $this->fakeMeta();
        $this->connect();
        $this->choose(['instagram' => '66']);
        $source = PerformanceSource::sole();
        $this->assertNull($source->error);
        $totals = Performance::totals($source, ['from' => '2026-12-01', 'to' => '2026-12-10'])['current'];
        $this->assertSame(['views' => 50, 'interactions' => 50, 'profile_views' => 50, 'clicks' => 50, 'average_daily_reach' => 5, 'followers' => 1200], $totals);
        // No follower figure that long ago: unknown, not zero.
        $this->assertNull(Performance::totals($source, ['from' => '2026-01-01', 'to' => '2026-01-10'])['current']['followers']);
        // Each day is asked from midnight to midnight in California.
        Http::assertSent(fn ($request) => str_contains($request->url(), '66/insights') && $request['since'] == strtotime('2026-12-28 08:00:00 UTC') && $request['until'] == strtotime('2026-12-29 07:59:59 UTC'));

        $this->assertSame(['901', '902'], PerformancePost::orderByDesc('published_at')->pluck('external_id')->all());
        $reel = PerformancePost::where('external_id', '901')->sole();
        $this->assertSame(['reel', 40, 40, 11, 2], [$reel->type, $reel->views, $reel->saves, $reel->likes, $reel->comments]);
        $this->assertSame([null, 3], array_values(PerformancePost::where('external_id', '902')->sole()->only(['views', 'likes'])));

        // The next sync leaves old posts alone.
        Http::fake(['graph.facebook.com/v27.0/902/insights*' => fn () => $this->fail('asked again')]);
        $this->post('/admin/marketing/performance/sync')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('performance_posts', 2);
        $this->get('/admin/marketing/performance')->assertOk();
    }

    public function test_facebook_survives_a_dropped_figure(): void
    {
        $this->fakeMeta();
        $this->connect();
        $this->choose(['facebook' => '55']);
        $source = PerformanceSource::sole();
        // It is still the 29th in California.
        $this->assertSame([null, '2025-10-01', '2026-12-28'], [$source->error, $source->data_from, $source->data_to]);
        $this->assertSame(454, DB::table('performance_daily')->count());
        $totals = Performance::totals($source, ['from' => '2026-12-01', 'to' => '2026-12-10'])['current'];
        $this->assertSame([70, 7, 510, null], [$totals['views'], $totals['average_daily_reach'], $totals['followers'], $totals['profile_views']]);
        $post = PerformancePost::sole();
        $this->assertSame([90, 60, 4, 6, 2, 3, 11], [$post->views, $post->reach, $post->clicks, $post->likes, $post->comments, $post->shares, $post->interactions]);
        Http::assertSent(fn ($request) => str_contains($request->url(), '55/insights') && $request->hasHeader('Authorization', 'Bearer page-token'));
        $this->assertStringNotContainsString('page-token', json_encode(DB::table('performance_sources')->get()));
    }

    public function test_a_used_up_limit_keeps_what_was_read(): void
    {
        $this->fakeMeta(['graph.facebook.com/v27.0/902/insights*' => self::no(80002)]);
        $this->connect();
        $this->choose(['instagram' => '66']);
        $source = PerformanceSource::sole();
        $this->assertStringContainsString('hourly limit', $source->error);
        $this->assertSame('2026-12-28', $source->data_to);
        $this->assertSame(['901'], PerformancePost::pluck('external_id')->all());
    }

    public function test_an_expired_token_is_reported(): void
    {
        $this->fakeMeta(['graph.facebook.com/v27.0/act_77/insights*' => self::no(190)]);
        $this->connect();
        $this->choose(['meta_ads' => '77']);
        $this->assertStringContainsString('Make a new one', PerformanceConnection::for('meta')->error);
        $this->get('/admin/marketing/performance')->assertOk();
    }

    public function test_google_and_meta_do_not_touch_each_other(): void
    {
        $this->fakeMeta();
        $google = PerformanceSource::create(['service' => 'search_console', 'external_id' => 'x', 'name' => 'x', 'active' => true]);
        PerformanceConnection::replace('google', ['type' => 'service_account', 'email' => 'x']);
        $this->connect();
        $this->choose(['facebook' => '55']);
        $this->assertTrue($google->fresh()->active);
        $this->post('/admin/marketing/performance/meta/disconnect', ['erase' => true])->assertSessionHasNoErrors();
        $this->assertSame(['x'], PerformanceSource::pluck('external_id')->all());
        $this->assertSame(['google'], PerformanceConnection::pluck('provider')->all());
        $this->assertDatabaseCount('performance_posts', 0);
        $this->assertDatabaseCount('performance_daily', 0);
    }

    public function test_agents_read_ads_and_posts(): void
    {
        $this->fakeMeta();
        $this->connect();
        $this->choose(['meta_ads' => '77', 'instagram' => '66']);
        $agent = User::factory()->create();
        foreach (['sunrice.access', 'sunrice.ai.connect', 'marketing.agent'] as $permission) {
            $agent->givePermissionTo(Permission::findOrCreate($permission));
        }
        [, $token] = AiToken::issue($agent->id, 'Test agent');
        $call = function (array $arguments) use ($token) {
            $result = $this->postJson('/mcp/marketing', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'marketing_performance', 'arguments' => $arguments]], ['Authorization' => 'Bearer '.$token])->assertOk()->json('result');

            return $result['isError'] ? $result['content'][0]['text'] : json_decode($result['content'][0]['text'], true);
        };
        $this->assertCount(2, $call([])['sources']);
        $campaigns = $call(['source' => 'meta_ads', 'report' => 'campaign']);
        $this->assertStringContainsString('goal of each campaign', implode(' ', $campaigns['notes']));
        $this->assertSame('Leads', $campaigns['rows'][0]['label']);
        $posts = $call(['source' => 'instagram', 'report' => 'post', 'metric' => 'likes', 'from' => '2026-01-01', 'to' => '2026-12-30']);
        $this->assertSame([2, 11, 3], [$posts['total'], $posts['rows'][0]['likes'], $posts['rows'][1]['likes']]);
        $this->assertSame(1, $call(['source' => 'instagram', 'report' => 'post', 'contains' => 'REEL'])['total']);
        $this->assertStringContainsString('not available', $call(['source' => 'meta_ads', 'report' => 'post']));
        $this->assertStringContainsString('not available', $call(['source' => 'instagram', 'report' => 'post', 'metric' => 'cost']));
        $this->assertStringContainsString('not available', $call(['source' => 'instagram', 'metric' => 'likes']));
        $this->assertSame(1200, end($call(['source' => 'instagram', 'trend' => 'month'])['trend'])['followers']);
    }
}
