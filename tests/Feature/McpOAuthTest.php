<?php

namespace Tests\Feature;

use App\Models\MarketingReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Sunrice\Admin\Actions\Permissions\SyncPermissions;
use Tests\TestCase;

class McpOAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(SyncPermissions::class)->handle();
    }

    /** Signs a client in as $user and returns its token. */
    private function connect(User $user): string
    {
        $verifier = str_repeat('v', 64);
        $redirect = 'https://chatgpt.com/connector_platform_oauth_redirect';
        $client = $this->postJson('/oauth/register', ['client_name' => 'ChatGPT', 'redirect_uris' => [$redirect]])->assertCreated()->json('client_id');
        $ask = ['client_id' => $client, 'redirect_uri' => $redirect, 'response_type' => 'code', 'code_challenge_method' => 'S256', 'resource' => url('/mcp/marketing'),
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=')];
        $this->actingAs($user)->get('/admin/oauth/authorize?'.http_build_query($ask))->assertOk()->assertSee('Connect ChatGPT to Marketing Engine?')->assertDontSee('Read only');
        parse_str(parse_url($this->post('/admin/oauth/authorize', $ask + ['decision' => 'approve'])->headers->get('Location'), PHP_URL_QUERY), $answer);
        $this->app['auth']->forgetGuards();

        return $this->post('/oauth/token', ['grant_type' => 'authorization_code', 'client_id' => $client, 'redirect_uri' => $redirect, 'code' => $answer['code'], 'code_verifier' => $verifier])->assertOk()->json('access_token');
    }

    private function rpc(string $path, string $token, string $method, array $params = [])
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->postJson($path, ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params]);
    }

    private function admin(): User
    {
        Role::findOrCreate('Super Admin', 'web');

        return User::factory()->create()->assignRole('Super Admin');
    }

    public function test_a_connected_admin_gets_the_marketing_tools_only(): void
    {
        $token = $this->connect($this->admin());
        $tools = array_column($this->rpc('/mcp/marketing', $token, 'tools/list')->assertOk()->json('result.tools'), 'name');
        $this->assertContains('propose_campaign', $tools);
        $this->assertNotContains('create_marketing_draft', $tools);
        // An admin's token would otherwise also open the general server.
        $this->rpc('/mcp', $token, 'tools/list')->assertUnauthorized();
    }

    public function test_a_proposal_waits_for_review(): void
    {
        $token = $this->connect($this->admin());
        $this->rpc('/mcp/marketing', $token, 'tools/call', ['name' => 'propose_campaign', 'arguments' => ['reason' => 'Test', 'changes' => ['title' => 'T', 'channel' => 'Ad', 'subject' => 'S', 'body' => 'B']]])->assertOk()->assertJsonPath('result.isError', false);
        $this->assertDatabaseHas('marketing_reviews', ['status' => 'pending']);
        $this->assertDatabaseCount('campaigns', 0);
    }

    public function test_the_user_approves_in_the_chat(): void
    {
        $admin = $this->admin();
        $token = $this->connect($admin);
        $call = fn (string $name, array $arguments) => $this->rpc('/mcp/marketing', $token, 'tools/call', ['name' => $name, 'arguments' => $arguments])->assertOk()->json('result');
        foreach (['One', 'Two', 'Three'] as $title) {
            $this->assertFalse($call('propose_campaign', ['reason' => 'Test', 'changes' => ['title' => $title, 'channel' => 'Ad', 'subject' => 'S', 'body' => 'B']])['isError']);
        }
        [$one, $two, $three] = MarketingReview::orderBy('id')->pluck('id')->all();

        $tool = collect($this->rpc('/mcp/marketing', $token, 'tools/list')->json('result.tools'))->firstWhere('name', 'decide_marketing_reviews');
        $this->assertTrue($tool['annotations']['destructiveHint']);

        // The second has another subject than the user was shown: only that one is refused.
        $result = json_decode($call('decide_marketing_reviews', ['decision' => 'approved', 'user_said' => 'ok, setuju', 'reviews' => [['review_id' => $one, 'subject' => 'One'], ['review_id' => $two, 'subject' => 'Other']]])['content'][0]['text'], true);
        $this->assertSame(['approved', 'not saved'], array_column($result['results'], 'status'));
        $this->assertDatabaseHas('campaigns', ['title' => 'One', 'launched_at' => null]);
        $this->assertDatabaseCount('campaigns', 1);
        $review = MarketingReview::find($one);
        $this->assertSame($admin->id, (int) $review->reviewer_id);
        $this->assertStringContainsString('ChatGPT (OAuth, mcp/marketing). User: "ok, setuju"', $review->feedback);

        $this->assertTrue($call('decide_marketing_reviews', ['decision' => 'returned', 'user_said' => 'jangan', 'reviews' => [['review_id' => $three, 'subject' => 'Three']]])['isError']);
        $this->assertFalse($call('decide_marketing_reviews', ['decision' => 'returned', 'user_said' => 'jangan', 'feedback' => 'Shorter', 'reviews' => [['review_id' => $three, 'subject' => 'Three']]])['isError']);
        $this->assertSame('returned', MarketingReview::find($three)->status);
        $this->assertStringContainsString('Already reviewed', $call('decide_marketing_reviews', ['decision' => 'approved', 'user_said' => 'x', 'reviews' => [['review_id' => $three, 'subject' => 'Three']]])['content'][0]['text']);
    }

    public function test_the_user_adds_a_missing_lifespan_in_the_chat(): void
    {
        $token = $this->connect($this->admin());
        $review = MarketingReview::create(['kind' => 'insights', 'subject' => 'Old', 'original' => [], 'changes' => ['title' => 'Old', 'finding' => 'F', 'relevance' => 'R'], 'reason' => 'x', 'agent' => 'Test', 'status' => 'pending', 'pending_key' => 'k']);
        $decide = fn (array $extra) => json_decode($this->rpc('/mcp/marketing', $token, 'tools/call', ['name' => 'decide_marketing_reviews', 'arguments' => ['decision' => 'approved', 'user_said' => 'ya', 'reviews' => [['review_id' => $review->id, 'subject' => 'Old'] + $extra]]])->json('result.content.0.text'), true)['results'][0];
        $this->assertStringContainsString('Choose the type of knowledge', $decide([])['error']);
        $this->assertSame('approved', $decide(['lifespan' => 'Periodical', 'period_from' => '2026-08-01', 'period_to' => '2026-11-30'])['status']);
        $this->assertDatabaseHas('insights', ['title' => 'Old', 'lifespan' => 'Periodical', 'review_at' => '2027-02-28']);
    }

    public function test_people_without_marketing_access_cannot_connect(): void
    {
        $user = User::factory()->create()->givePermissionTo(Permission::whereIn('name', ['sunrice.access', 'sunrice.ai.connect'])->get());
        $redirect = 'http://localhost:1/callback';
        $client = $this->postJson('/oauth/register', ['redirect_uris' => [$redirect]])->json('client_id');
        $this->actingAs($user)->get('/admin/oauth/authorize?'.http_build_query(['client_id' => $client, 'redirect_uri' => $redirect, 'response_type' => 'code', 'code_challenge_method' => 'S256', 'code_challenge' => str_repeat('a', 43)]))->assertOk()->assertSee('may not use Marketing Engine');
    }
}
