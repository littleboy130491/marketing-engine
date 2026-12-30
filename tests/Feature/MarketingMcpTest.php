<?php

namespace Tests\Feature;

use App\Jobs\SendOutreach;
use App\Models\Account;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\ContentIdea;
use App\Models\Insight;
use App\Models\MarketingReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Sunrice\Admin\Ai\AiToken as ApiToken;
use Tests\TestCase;

class MarketingMcpTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private User $human;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->agent = User::factory()->create();
        $this->human = User::factory()->create()->assignRole(Role::findOrCreate('Super Admin'));
        foreach (['sunrice.access', 'sunrice.ai.connect', 'marketing.agent'] as $permission) {
            $this->agent->givePermissionTo(Permission::findOrCreate($permission));
        }
        [, $this->token] = ApiToken::issue($this->agent->id, 'Test agent');
    }

    private function rpc(string $method, array $params = [])
    {
        return $this->postJson('/mcp/marketing', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], ['Authorization' => 'Bearer '.$this->token]);
    }

    private function tool(string $name, array $args = [], bool $fail = false)
    {
        $result = $this->rpc('tools/call', ['name' => $name, 'arguments' => $args])->assertOk()->json('result');
        $text = $result['content'][0]['text'];
        $this->assertSame($fail, $result['isError'], $text);

        return $fail ? $text : json_decode($text, true, flags: JSON_THROW_ON_ERROR);
    }

    private function decide($id, $data)
    {
        return $this->actingAs($this->human)->post('/admin/marketing/reviews/'.$id, $data);
    }

    public function test_mcp_guide_and_live_tool_schemas_are_discoverable(): void
    {
        $guide = $this->tool('marketing_docs')['guide'];
        $this->assertSame(file_get_contents(base_path('MCP.md')), $guide);
        $this->assertSame('marketing://docs/guide', $this->rpc('resources/list')->json('result.resources.0.uri'));
        $this->assertSame($guide, $this->rpc('resources/read', ['uri' => 'marketing://docs/guide'])->json('result.contents.0.text'));
        foreach ($this->rpc('tools/list')->json('result.tools') as $tool) {
            $this->assertStringContainsString($tool['name'], $guide);
            $this->assertSame($tool['inputSchema'], $this->tool('marketing_docs', ['tool' => $tool['name']])['inputSchema']);
        }
        $this->tool('marketing_docs', ['tool' => '../.env'], true);
        foreach (['gather_insights', 'content_ideation'] as $name) {
            $this->assertStringContainsString('marketing_docs', $this->rpc('prompts/get', ['name' => $name])->json('result.messages.0.content.text'));
        }
    }

    public function test_insight_review_to_content_idea_and_versioned_update(): void
    {
        $links = [
            ['type' => 'Source', 'url' => 'https://example.org/report', 'label' => 'Report'],
            ['type' => 'Document', 'url' => 'https://example.org/notes'],
        ];
        $extra = [['label' => 'Sample size', 'value' => '12 interviews']];
        $changes = ['title' => 'Booking friction', 'finding' => 'Guests asked about fees', 'relevance' => 'Potential checkout friction', 'confidence' => 'Low', 'lifespan' => 'Evergreen', 'observed_on' => today()->toDateString(), 'links' => $links, 'additional_fields' => $extra];
        $id = $this->tool('propose_insight', ['reason' => 'Interviews', 'changes' => $changes])['review_id'];
        $this->assertDatabaseCount('insights', 0);
        $this->assertSame(0, $this->tool('marketing_records', ['kind' => 'insights'])['total']);
        $this->decide($id, ['decision' => 'approved', 'changes' => ['confidence' => 'Medium']])->assertSessionHasNoErrors();
        $source = $this->tool('marketing_reviews', ['review_id' => $id])['record_id'];
        $insight = $this->tool('marketing_records', ['kind' => 'insights', 'record_id' => $source]);
        $this->assertSame('Medium', $insight['fields']['confidence']);
        $this->assertSame($links, $insight['fields']['links']);
        $this->assertSame($extra, $insight['fields']['additional_fields']);
        $this->assertSame(1, $this->tool('marketing_records', ['kind' => 'insights', 'search' => 'fees'])['total']);
        $idea = ['title' => 'Booking fees explained', 'angle' => 'Give guests a comparison', 'insight_id' => $source, 'topic' => 'Pricing', 'status' => 'Backlog', 'links' => $links, 'additional_fields' => $extra];
        $review = $this->tool('propose_content_idea', ['reason' => 'Answer questions', 'changes' => $idea])['review_id'];
        $this->assertDatabaseCount('content_ideas', 0);
        $this->decide($review, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $list = $this->tool('marketing_records', ['kind' => 'content_ideas', 'insight_id' => $source, 'status' => 'Backlog', 'topic' => 'Pricing']);
        $this->assertSame(1, $list['total']);
        $record = $this->tool('marketing_records', ['kind' => 'content_ideas', 'record_id' => $list['records'][0]['id']]);
        $this->assertSame($source, $record['fields']['insight_id']);
        $this->assertSame($links, $record['fields']['links']);
        $this->assertSame($extra, $record['fields']['additional_fields']);
        $patch = ['record_id' => $record['id'], 'reason' => 'Plan', 'changes' => ['target_date' => '2027-02-01']];
        $this->tool('propose_content_idea', $patch, true);
        $update = $this->tool('propose_content_idea', $patch + ['version' => $record['version']])['review_id'];
        $this->actingAs($this->human)->post('/admin/marketing/content-ideas/'.$record['id'], array_replace($idea, ['status' => 'Ready']))->assertSessionHasNoErrors();
        $this->decide($update, ['decision' => 'approved'])->assertSessionHasErrors('review');
        $this->assertDatabaseCount('campaigns', 0);
    }

    public function test_editorial_validation_and_permissions(): void
    {
        $draft = ['title' => 'Guide', 'angle' => 'A useful comparison'];
        foreach ([
            ['insight_id' => 9999],
            ['links' => [['type' => 'Source', 'url' => 'javascript:alert(1)']]],
            ['target_date' => '2026-02-30'],
            ['status' => 'Published'],
            ['website' => 'https://example.org'],
        ] as $invalid) {
            $this->tool('propose_content_idea', ['reason' => 'Test', 'changes' => $draft + $invalid], true);
        }
        $this->tool('propose_insight', ['reason' => 'Missing relevance', 'changes' => ['title' => 'Question', 'finding' => 'Observation']], true);
        $this->assertDatabaseCount('marketing_reviews', 0);
        foreach (['insights', 'content-ideas'] as $slug) {
            $this->actingAs($this->agent)->post('/admin/marketing/'.$slug, $draft)->assertForbidden();
            $this->actingAs($this->human)->get('/admin/marketing/'.$slug)->assertOk();
        }
        $this->post('/admin/marketing/insights', ['title' => 'Test', 'finding' => 'Question', 'relevance' => 'Buyer education', 'lifespan' => 'Evergreen'])->assertSessionHasNoErrors();
        $this->get('/admin/marketing/content-ideas?insight_id=1&create=1')->assertOk()->assertViewHas('page', fn ($p) => data_get($p, 'props.edit.insight_id') === 1);
        $this->post('/admin/marketing/content-ideas', $draft + ['insight_id' => 1])->assertSessionHasNoErrors();
        $this->get('/admin/marketing/content-ideas?search=comparison')->assertOk()->assertSee('Guide');
        $this->get('/admin/marketing/insights?edit=1')->assertOk()->assertSee('Buyer education');
    }

    public function test_outdated_insights_leave_the_context_but_not_the_history(): void
    {
        $this->travelTo('2026-12-30');
        $base = ['finding' => 'F', 'relevance' => 'R'];
        $save = function (array $values) use ($base): Insight {
            $this->actingAs($this->human)->post('/admin/marketing/insights', $values + $base)->assertSessionHasNoErrors();

            return Insight::latest('id')->first();
        };
        $evergreen = $save(['title' => 'Evergreen', 'lifespan' => 'Evergreen', 'observed_on' => '2026-12-29']);
        $autumn = $save(['title' => 'Autumn', 'lifespan' => 'Periodical', 'period_from' => '2026-08-01', 'period_to' => '2026-11-30']);
        $paused = $save(['title' => 'Paused', 'lifespan' => 'Situational', 'holds_while' => 'Ads are paused']);
        $this->assertSame(['2027-12-29', '2027-02-28', '2027-01-30'], [$evergreen->review_at, $autumn->review_at, $paused->review_at]);

        // Each type asks for what it depends on.
        foreach ([['lifespan' => 'Periodical'], ['lifespan' => 'Periodical', 'period_from' => '2026-02-01', 'period_to' => '2026-01-01'], ['lifespan' => 'Situational'], []] as $bad) {
            $this->tool('propose_insight', ['reason' => 'x', 'changes' => $base + ['title' => 'Bad'] + $bad], true);
        }

        // Past its date: still there, but marked and last.
        $this->travelTo('2027-02-01');
        $context = $this->tool('marketing_context');
        $this->assertSame(['Current', 'Current', 'Due for a check'], array_column($context['insights_in_use'], 'freshness'));
        $this->assertSame('Paused', $context['insights_in_use'][2]['title']);
        $this->actingAs($this->human)->get('/admin/marketing/insights?show=due')->assertOk()->assertViewHas('page', fn ($p) => array_column(data_get($p, 'props.records.data'), 'title') === ['Paused'] && data_get($p, 'props.dueInsights') === 1);
        $this->post('/admin/marketing/insights/'.$paused->id.'/confirm')->assertSessionHasNoErrors();
        $this->assertSame('2027-03-01', $paused->fresh()->review_at);

        // Newer data replaces it with one approval; the old numbers stay.
        $review = $this->tool('propose_insight', ['reason' => 'New data', 'changes' => $base + ['title' => 'Winter', 'lifespan' => 'Periodical', 'period_from' => '2026-12-01', 'period_to' => '2027-01-31', 'supersedes_id' => $autumn->id]])['review_id'];
        $this->decide($review, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $winter = Insight::latest('id')->first();
        $this->assertNotContains('Autumn', array_column($this->tool('marketing_context')['insights_in_use'], 'title'));
        $this->assertNotContains('Autumn', array_column($this->tool('marketing_records', ['kind' => 'insights'])['records'], 'title'));
        $old = collect($this->tool('marketing_records', ['kind' => 'insights', 'history' => true])['records'])->firstWhere('title', 'Autumn');
        $this->assertSame(['Replaced', $winter->id], [$old['freshness'], $old['replaced_by']]);
        $this->assertSame('Replaced', $this->tool('marketing_records', ['kind' => 'insights', 'record_id' => $autumn->id])['freshness']);

        // Never in a circle: both would disappear.
        $this->actingAs($this->human)->post('/admin/marketing/insights/'.$autumn->id, $base + ['title' => 'Autumn', 'lifespan' => 'Periodical', 'period_from' => '2026-08-01', 'period_to' => '2026-11-30', 'supersedes_id' => $winter->id])->assertSessionHasErrors('supersedes_id');

        // Archived ones leave too, and an idea built on old data says so.
        ContentIdea::create(['title' => 'Idea', 'angle' => 'A', 'insight_id' => $autumn->id, 'status' => 'Backlog']);
        $this->assertSame('Replaced', $this->tool('marketing_records', ['kind' => 'content_ideas'])['records'][0]['insight_freshness']);
        $evergreen->update(['status' => 'Archived']);
        $this->assertNotContains('Evergreen', array_column($this->tool('marketing_context')['insights_in_use'], 'title'));
        $this->assertSame(1, $this->tool('marketing_records', ['kind' => 'insights', 'status' => 'Archived'])['total']);
        foreach (['', '?show=history', '?show=all', '?status=Archived'] as $query) {
            $this->actingAs($this->human)->get('/admin/marketing/insights'.$query)->assertOk();
        }
    }

    public function test_a_reviewer_completes_an_insight_proposed_before_lifespans(): void
    {
        $changes = ['title' => 'Old proposal', 'finding' => 'F', 'relevance' => 'R', 'status' => 'Active'];
        $review = MarketingReview::create(['kind' => 'insights', 'subject' => 'Old proposal', 'original' => [], 'changes' => $changes, 'reason' => 'x', 'agent' => 'Test', 'author_id' => $this->agent->id, 'status' => 'pending', 'pending_key' => 'k']);
        $this->decide($review->id, ['decision' => 'approved'])->assertSessionHasErrors('lifespan');
        $this->decide($review->id, ['decision' => 'approved', 'changes' => $changes + ['segment' => 'Not proposed', 'lifespan' => 'Evergreen']])->assertSessionHasErrors('changes');
        $this->decide($review->id, ['decision' => 'approved', 'changes' => $changes + ['lifespan' => 'Situational', 'holds_while' => 'Ads are paused']])->assertSessionHasNoErrors();
        $this->assertSame('Ads are paused', Insight::sole()->holds_while);
    }

    public function test_auth_and_tools()
    {
        $this->postJson('/mcp/marketing', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
        $tools = $this->rpc('tools/list')->assertOk()->json('result.tools');
        $this->assertCount(15, $tools);
        $this->assertNotContains('run_command', array_column($tools, 'name'));
        $this->assertNotContains('create_marketing_draft', array_column($tools, 'name'));
        // An agent-only account can't approve its own proposals.
        $this->assertNotContains('decide_marketing_reviews', array_column($tools, 'name'));
        $this->assertStringNotContainsString('approved', (string) json_encode($this->rpc('tools/call', ['name' => 'decide_marketing_reviews', 'arguments' => ['decision' => 'approved', 'user_said' => 'x', 'reviews' => [['review_id' => 1, 'subject' => 'x']]]])->json('result')));
        $this->assertFalse($this->agent->can('marketing.send'));
        $this->actingAs($this->agent)->get('/admin/marketing/reviews')->assertForbidden();
        $this->actingAs($this->agent)->get('/admin')->assertForbidden();
        $this->agent->revokePermissionTo('marketing.agent');
        $this->rpc('tools/list')->assertForbidden();
    }

    public function test_an_agent_asks_for_a_launch_and_only_a_person_sends_it(): void
    {
        config(['marketing.live' => true, 'mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'localhost', 'mail.from.address' => 'a@example.org']);
        Queue::fake();
        $ready = ['kind' => 'prospects', 'stage' => 'Qualified', 'consent' => 'Form', 'consented_at' => now()];
        $one = Account::create($ready + ['company' => 'One', 'need' => 'design', 'email' => 'one@example.org']);
        $noNeed = Account::create($ready + ['company' => 'Two', 'email' => 'two@example.org']);
        $noConsent = Account::create(['kind' => 'prospects', 'stage' => 'Qualified', 'company' => 'Three', 'need' => 'x', 'email' => 'three@example.org']);
        $campaign = Campaign::create(['title' => 'Hi', 'channel' => 'Email', 'subject' => 'For {company}', 'body' => 'About {need}']);
        $ask = fn (array $ids, bool $fail = false) => $this->tool('request_campaign_launch', ['campaign_id' => $campaign->id, 'prospect_ids' => $ids, 'reason' => 'They asked for a quote'], $fail);

        $this->assertStringContainsString((string) $noConsent->id, $ask([$one->id, $noConsent->id], true));
        $this->assertStringContainsString('Missing need', $ask([$noNeed->id], true));
        $this->assertNull($campaign->fresh()->launch_request);

        $this->assertSame(1, $ask([$one->id])['recipients']);
        $this->assertSame([$one->id], $campaign->fresh()->launch_request['ids']);
        $this->assertNull($campaign->fresh()->launched_at);
        $this->assertDatabaseCount('deliveries', 0);

        // The agent can't confirm its own request, with its token or signed in.
        $launch = '/admin/marketing/campaigns/'.$campaign->id.'/launch';
        $data = ['ids' => [$one->id], 'confirm' => true, 'version' => $campaign->fresh()->version, 'reviews' => [$one->id => $one->fresh()->reviewVersion(new Business)]];
        $this->app['auth']->forgetGuards();
        $this->postJson($launch, $data, ['Authorization' => 'Bearer '.$this->token])->assertUnauthorized();
        $this->actingAs($this->agent)->post($launch, $data)->assertForbidden();
        Queue::assertNothingPushed();

        $this->actingAs($this->human)->post('/admin/marketing/campaigns/'.$campaign->id.'/decline-launch')->assertSessionHasNoErrors();
        $this->assertNull($campaign->fresh()->launch_request);
        $ask([$one->id]);
        $this->actingAs($this->human)->post($launch, $data)->assertSessionHasNoErrors();
        Queue::assertPushed(SendOutreach::class, 1);
        $ask([$one->id], true);
    }

    public function test_a_person_rejects_and_can_take_it_back(): void
    {
        $propose = fn () => $this->tool('propose_campaign', ['reason' => 'Test', 'changes' => ['title' => 'Same name', 'channel' => 'Ad', 'subject' => 'S', 'body' => 'B']]);
        $propose();
        $review = MarketingReview::sole();
        $path = '/admin/marketing/reviews/'.$review->id;
        $this->actingAs($this->human)->post($path, ['decision' => 'rejected'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $review->fresh()->status);
        $this->assertDatabaseCount('campaigns', 0);
        $this->assertSame($review->id, $this->tool('marketing_reviews', ['status' => 'rejected'])['reviews'][0]['id']);
        $this->actingAs($this->human)->get('/admin/marketing/reviews?status=rejected')->assertOk();

        // Not while a newer proposal for the same thing is waiting.
        $newer = $review->replicate()->fill(['status' => 'pending', 'pending_key' => hash('sha256', 'campaigns|same name')]);
        $newer->save();
        $this->actingAs($this->human)->post($path.'/reopen')->assertSessionHasErrors('review');
        $this->post('/admin/marketing/reviews/'.$newer->id, ['decision' => 'rejected', 'feedback' => 'Not relevant'])->assertSessionHasNoErrors();
        $this->post($path.'/reopen')->assertSessionHasNoErrors();
        $this->assertSame('pending', $review->fresh()->status);
        $this->post($path, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('campaigns', ['title' => 'Same name']);
        $this->post($path.'/reopen')->assertSessionHasErrors('review');
        $this->actingAs($this->agent)->post($path.'/reopen')->assertForbidden();
    }

    public function test_rejected_work_cannot_come_back(): void
    {
        $prospect = fn (array $changes, bool $fail = false) => $this->tool('propose_prospect', ['reason' => 'Fits', 'changes' => $changes], $fail);
        $reject = fn (int $id, ?string $why = null) => $this->decide($id, ['decision' => 'rejected', 'feedback' => $why])->assertSessionHasNoErrors();
        $reject($prospect(['company' => 'PT. Hotel Melati', 'website' => 'https://www.melati.example', 'email' => 'info@melati.example'])['review_id'], 'Too small for us');
        $reject($prospect(['company' => 'On Instagram', 'website' => 'https://instagram.com/one'])['review_id']);
        foreach ([['company' => 'pt hotel melati'], ['company' => 'Melati Group', 'website' => 'http://melati.example/about'], ['company' => 'Other', 'email' => 'INFO@melati.example'], ['company' => 'New', 'website' => 'https://www.instagram.com/one/']] as $again) {
            $this->assertStringContainsString('rejected this before', $prospect($again, true));
        }
        $this->assertStringContainsString('Too small for us', $prospect(['company' => 'PT Hotel Melati'], true));
        // Another profile on the same platform, and the same name as something else, are fine.
        $prospect(['company' => 'Two', 'website' => 'https://instagram.com/two']);
        $this->tool('propose_competitor', ['reason' => 'x', 'changes' => ['company' => 'PT Hotel Melati']]);

        // For a saved record only the same change is refused.
        $saved = Account::create(['kind' => 'prospects', 'company' => 'Saved', 'stage' => 'New']);
        $update = fn (array $changes, bool $fail = false) => $this->tool('propose_prospect', ['record_id' => $saved->id, 'version' => $this->tool('marketing_records', ['kind' => 'prospects', 'record_id' => $saved->id])['version'], 'reason' => 'x', 'changes' => $changes], $fail);
        $reject($update(['segment' => 'Hotels', 'need' => 'SEO'])['review_id']);
        $update(['segment' => 'Hotels'], true);
        $update(['segment' => 'Villas', 'need' => 'SEO']);

        // A refused first profile doesn't stop every later one.
        $business = ['name' => 'Studio', 'audience' => 'Hotels', 'offer' => 'Design'];
        $reject($this->tool('propose_business', ['reason' => 'x', 'changes' => $business])['review_id']);
        $this->tool('propose_business', ['reason' => 'x', 'changes' => $business], true);
        $this->tool('propose_business', ['reason' => 'x', 'changes' => ['audience' => 'Villas'] + $business]);
    }

    public function test_agents_see_the_taste_of_the_user(): void
    {
        $idea = fn (string $title) => $this->tool('propose_content_idea', ['reason' => 'x', 'changes' => ['title' => $title, 'angle' => 'Long angle']])['review_id'];
        $this->decide($idea('Cheap websites'), ['decision' => 'rejected', 'feedback' => 'Too salesy'])->assertSessionHasNoErrors();
        foreach (['A', 'B'] as $title) {
            $this->decide($idea($title), ['decision' => 'returned', 'feedback' => 'Add a source'])->assertSessionHasNoErrors();
        }
        $this->decide($idea('A very long title'), ['decision' => 'approved', 'changes' => ['title' => 'Short', 'angle' => 'Long angle']])->assertSessionHasNoErrors();
        $this->decide($idea('Unedited'), ['decision' => 'approved'])->assertSessionHasNoErrors();
        $profile = ['name' => 'Studio', 'audience' => 'Hotels', 'offer' => 'Design', 'preferences' => 'Never lead with price.'];
        $this->actingAs($this->human)->post('/admin/marketing/business', $profile)->assertSessionHasNoErrors();

        $context = $this->tool('marketing_context');
        $taste = $context['taste'];
        $this->assertSame('Never lead with price.', $taste['preferences']);
        $this->assertSame([1, 'Cheap websites', 'Too salesy'], [$taste['rejected_total'], $taste['rejected'][0]['subject'], $taste['rejected'][0]['why']]);
        $this->assertCount(1, $taste['asked_to_change']); // the same words once
        $this->assertSame([['title' => ['proposed' => 'A very long title', 'saved' => 'Short']]], array_column($taste['edited_before_approving'], 'edits'));

        // Agents suggest a rule, the user decides.
        $id = $this->tool('propose_business', ['record_id' => 1, 'version' => $context['business_version'], 'reason' => 'Reviews 1 to 3', 'changes' => ['preferences' => "Never lead with price.\nAlways cite a source."]])['review_id'];
        $this->assertSame('Never lead with price.', $this->tool('marketing_context')['taste']['preferences']);
        $this->decide($id, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('cite a source', $this->tool('marketing_context')['taste']['preferences']);
    }

    public function test_agent_writes_and_human_edits()
    {
        $a = ['reason' => 'Based on customer interviews', 'changes' => ['name' => 'Studio', 'audience' => 'Hotels', 'offer' => 'Design']];
        $id = $this->tool('propose_business', $a)['review_id'];
        $this->assertSame($id, $this->tool('propose_business', $a)['review_id']);
        $this->assertDatabaseCount('businesses', 0);
        $this->actingAs($this->agent)->post('/admin/marketing/reviews/'.$id, ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($this->human)->get('/admin/marketing/reviews')->assertOk()->assertSee('Test agent');
        $this->decide($id, ['decision' => 'approved', 'changes' => ['offer' => 'Web design']])->assertSessionHasNoErrors();
        $this->assertSame('Web design', Business::sole()->offer);
        $this->decide($id, ['decision' => 'approved'])->assertSessionHasErrors('review');
        $this->assertSame('Web design', $this->tool('marketing_reviews', ['review_id' => $id])['approved']['offer']);
        $record = $this->tool('marketing_records', ['kind' => 'business']);
        $this->assertSame($record['version'], $this->tool('marketing_context')['business_version']);
        $update = $this->tool('propose_business', ['version' => $record['version'], 'changes' => ['proof' => 'Case study'], 'reason' => 'Evidence'])['review_id'];
        Business::sole()->update(['proof' => 'Human edit']);
        $this->decide($update, ['decision' => 'approved'])->assertSessionHasErrors('review');
        $this->assertSame('Human edit', Business::sole()->proof);
        $this->decide($update, ['decision' => 'returned', 'feedback' => 'Use the verified quote'])->assertSessionHasNoErrors();
        $this->assertSame('Use the verified quote', $this->tool('marketing_reviews', ['status' => 'returned'])['reviews'][0]['feedback']);
    }

    public function test_research_to_proposal_and_campaign()
    {
        Http::preventStrayRequests();
        Http::fake(['*/v2/search' => Http::response(['success' => true, 'data' => ['web' => [['title' => 'Inn', 'url' => 'https://example.org']]]])]);
        config(['marketing.firecrawl' => 'testing']);
        $result = $this->tool('research_companies', ['query' => 'Bali hotels']);
        $a = ['reason' => 'Search result', 'changes' => $result['results'][0]];
        $this->tool('propose_prospect', ['reason' => 'unsafe', 'changes' => ['company' => 'Hotel', 'consented_at' => now()->toISOString()]], true);
        $id = $this->tool('propose_prospect', $a)['review_id'];
        $this->decide($id, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $person = Account::sole();
        $this->assertNull($person->consented_at);
        $this->assertSame('Inn', $this->tool('marketing_records', ['kind' => 'prospects'])['records'][0]['company']);
        $person->update(['consent' => 'Manual', 'consented_at' => now(), 'email' => 'old@example.org']);
        $read = $this->tool('marketing_records', ['kind' => 'prospects', 'record_id' => $person->id]);
        $this->assertArrayNotHasKey('consent', $read['fields']);
        $id = $this->tool('propose_prospect', ['record_id' => $person->id, 'version' => $read['version'], 'reason' => 'Correction', 'changes' => ['email' => 'new@example.org']])['review_id'];
        $this->decide($id, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertNull($person->fresh()->consented_at);
        $id = $this->tool('propose_competitor', ['reason' => 'Review', 'changes' => ['company' => 'Other', 'gap' => 'Pricing']])['review_id'];
        $this->decide($id, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $id = $this->tool('propose_campaign', ['changes' => ['title' => 'Pilot', 'subject' => 'Hi {company}', 'body' => 'Welcome', 'channel' => 'Email', 'segment' => 'Hotels'], 'reason' => 'Experiment'])['review_id'];
        $this->assertDatabaseCount('campaigns', 0);
        $this->decide($id, ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('Hi Inn', $this->tool('preview_marketing_message', ['campaign_id' => Campaign::sole()->id, 'prospect_id' => $person->id])['subject']);
        $this->assertSame(1, $this->tool('marketing_analysis')['stages']['New']);
        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_agents_receive_format_guidance_and_reviewers_can_refine_extra_fields(): void
    {
        $tools = collect($this->rpc('tools/list')->json('result.tools'))->keyBy('name');
        foreach (['business', 'competitor', 'prospect', 'campaign'] as $kind) {
            $schema = $tools['propose_'.$kind]['inputSchema']['properties']['changes']['properties'];
            $this->assertSame(['label', 'value'], $schema['additional_fields']['items']['required']);
            $this->assertSame(25, $schema['additional_fields']['maxItems']);
            if ($kind !== 'campaign') {
                $this->assertStringContainsString('Direct booking portal', $schema['links']['items']['properties']['label']['description']);
            }
        }

        $rows = [
            ['label' => 'Booking engine', 'value' => 'Cloudbeds', 'type' => 'Observation', 'source_url' => 'https://example.org/book'],
            ['label' => 'Peak season', 'value' => 'June to August', 'type' => 'Hypothesis'],
        ];
        $id = $this->tool('propose_prospect', ['reason' => 'Booking flow', 'changes' => ['company' => 'Inn', 'additional_fields' => $rows]])['review_id'];
        $this->assertDatabaseCount('accounts', 0);
        $rows[1]['value'] = 'July to August';
        $this->decide($id, ['decision' => 'approved', 'changes' => ['additional_fields' => $rows]])->assertSessionHasNoErrors();
        $record = $this->tool('marketing_records', ['kind' => 'prospects', 'record_id' => Account::sole()->id]);
        $this->assertSame($rows, $record['fields']['additional_fields']);
        $this->assertNull(Account::sole()->consented_at);
        $id = $this->tool('propose_prospect', ['record_id' => $record['id'], 'version' => $record['version'], 'reason' => 'Update', 'changes' => ['goal' => 'Increase bookings']])['review_id'];
        Account::sole()->update(['additional_fields' => []]);
        $this->decide($id, ['decision' => 'approved'])->assertSessionHasErrors('review');
    }

    public function test_invalid_extra_rows_are_rejected(): void
    {
        $row = ['label' => 'Booking engine', 'value' => 'Cloudbeds'];
        foreach ([
            [$row, ['label' => ' booking ENGINE ', 'value' => 'Other']],
            [['label' => 'Empty']],
            [$row + ['source_url' => 'javascript:alert(1)']],
            [$row + ['consented_at' => '2026-01-01']],
            [$row + ['type' => 'Unsupported']],
        ] as $invalid) {
            $this->tool('propose_competitor', ['reason' => 'Review', 'changes' => ['company' => 'Hotel', 'additional_fields' => $invalid]], true);
        }
        $this->assertDatabaseCount('marketing_reviews', 0);
    }

    public function test_human_can_save_update_and_clear_extra_fields(): void
    {
        $this->actingAs($this->human);
        $rows = [['label' => 'Season', 'value' => 'Winter']];
        $business = ['name' => 'Studio', 'audience' => 'Hotels', 'offer' => 'Design'];
        $this->post('/admin/marketing/business', $business + ['additional_fields' => $rows])->assertSessionHasNoErrors();
        $this->post('/admin/marketing/business', $business)->assertSessionHasNoErrors();
        $this->assertSame($rows, Business::sole()->additional_fields);
        $draft = ['channel' => 'Ad', 'title' => 'Pilot', 'subject' => 'Subject', 'body' => 'Body'];
        $this->post('/admin/marketing/campaigns', $draft + ['additional_fields' => $rows])->assertSessionHasNoErrors();
        $path = '/admin/marketing/campaigns/'.Campaign::sole()->id;
        $rows[0]['value'] = 'Spring';
        $this->post($path, $draft + ['additional_fields' => $rows])->assertSessionHasNoErrors();
        $this->assertSame($rows, Campaign::sole()->additional_fields);
        $this->post($path, $draft + ['additional_fields' => []])->assertSessionHasNoErrors();
        $this->assertSame([], Campaign::sole()->additional_fields);
    }

    public function test_review_and_read_multiple_links()
    {
        $links = [['type' => 'Website', 'url' => 'https://shop.example.org'], ['type' => 'Google Business Profile', 'url' => 'https://maps.google.com/?q=Hotel', 'label' => 'Hotel']];
        $args = ['reason' => 'Public profiles', 'changes' => ['company' => 'Inn', 'website' => 'https://example.org', 'links' => $links]];
        $id = $this->tool('propose_prospect', $args)['review_id'];
        $links[1]['label'] = 'Main hotel';
        $this->decide($id, ['decision' => 'approved', 'changes' => ['links' => $links]])->assertSessionHasNoErrors();
        $record = $this->tool('marketing_records', ['kind' => 'prospects', 'record_id' => Account::sole()->id]);
        $this->assertSame($links, $record['fields']['links']);
        $this->assertSame('https://example.org', $record['fields']['website']);
        $args['changes']['links'][0]['url'] = 'javascript:alert(1)';
        $this->tool('propose_competitor', $args, true);
    }

    public function test_profile_links_editing_and_validation()
    {
        $this->actingAs($this->human);
        $data = ['name' => 'Company', 'audience' => 'Hotels', 'offer' => 'Analysis', 'website' => 'https://example.org', 'links' => [['type' => 'Instagram', 'url' => 'https://instagram.com/example'], ['type' => 'Website', 'url' => 'https://second.example.org']]];
        $this->post('/admin/marketing/business', $data)->assertSessionHasNoErrors();
        $this->assertSame($data['links'], Business::sole()->links);
        $data['links'][] = $data['links'][0];
        $this->post('/admin/marketing/business', $data)->assertSessionHasErrors('links.2.url');
        $data['links'] = [];
        $this->post('/admin/marketing/business', $data)->assertSessionHasNoErrors();
        $this->assertSame([], Business::sole()->links);
        $this->post('/admin/marketing/accounts', ['company' => 'Other', 'kind' => 'competitors', 'website' => 'https://example.org', 'links' => [['type' => 'Website', 'url' => 'https://example.org']]])->assertSessionHasErrors('links.0.url');
    }
}
