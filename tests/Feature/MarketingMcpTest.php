<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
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

    public function test_auth_and_tools()
    {
        $this->postJson('/mcp/marketing', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
        $tools = $this->rpc('tools/list')->assertOk()->json('result.tools');
        $this->assertCount(10, $tools);
        $this->assertNotContains('run_command', array_column($tools, 'name'));
        $this->assertNotContains('create_marketing_draft', array_column($tools, 'name'));
        $this->assertFalse($this->agent->can('marketing.send'));
        $this->actingAs($this->agent)->get('/admin/marketing/reviews')->assertForbidden();
        $this->actingAs($this->agent)->get('/admin')->assertForbidden();
        $this->agent->revokePermissionTo('marketing.agent');
        $this->rpc('tools/list')->assertForbidden();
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
