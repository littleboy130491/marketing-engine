<?php

namespace Tests\Feature;

use App\Jobs\SendOutreach;
use App\Mcp\CreateMarketingDraft;
use App\Mcp\MarketingContext;
use App\Models\Account;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\Delivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MarketingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Super Admin'));
        $this->actingAs($user);
    }

    public function test_access_and_pages(): void
    {
        $this->get('/admin/marketing/overview')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->create())->get('/admin/marketing/overview')->assertForbidden();
        $this->admin();
        foreach (['overview', 'prospects', 'competitors', 'campaigns', 'business', 'discover'] as $page) {
            $this->get('/admin/marketing/'.$page)->assertOk()->assertSee('marketing.js')->assertViewHas('page', fn ($data) => $data['component'] === 'Marketing/Workspace');
        }
    }

    public function test_standalone_panel_and_old_bookmarks(): void
    {
        $this->admin();
        $this->get('/cms/marketing/prospects?stage=Eligible')->assertRedirect('/admin/marketing/prospects?stage=Eligible');
        $this->get('/admin/settings/branding')->assertOk();
        foreach (['general', 'code-snippet', 'languages', 'seo'] as $section) {
            $this->get('/admin/settings/'.$section)->assertNotFound();
        }
    }

    public function test_profile_discovery_and_records(): void
    {
        $this->admin();
        $this->post('/admin/marketing/business', ['name' => 'Studio', 'offer' => 'Sites', 'audience' => 'Hotels'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('businesses', ['name' => 'Studio']);
        config(['marketing.firecrawl' => 'test']);
        Http::preventStrayRequests();
        Http::fake(['*/v2/search' => Http::response(['success' => true, 'data' => ['web' => [['title' => 'Inn', 'url' => 'https://example.org']]]]), '*/v2/scrape' => Http::response(['success' => true, 'data' => ['markdown' => 'Research']])]);
        $this->post('/admin/marketing/discover', ['query' => 'Hotels'])->assertSessionHas('results.0.company', 'Inn');
        $this->post('/admin/marketing/discover', ['url' => 'https://example.org'])->assertSessionHas('research', 'Research');
        $this->post('/admin/marketing/accounts', ['kind' => 'competitors', 'company' => 'Studio B', 'gap' => 'Design'])->assertSessionHasNoErrors();
        $data = ['kind' => 'prospects', 'company' => 'Inn', 'stage' => 'Qualified', 'email' => 'INFO@example.org'];
        $this->post('/admin/marketing/accounts', $data)->assertSessionHasNoErrors();
        $this->post('/admin/marketing/accounts', $data)->assertSessionHasErrors('company');
        $this->assertCount(0, Account::eligible()->get());
        $id = Account::whereCompany('Inn')->firstOrFail()->id;
        $this->post('/admin/marketing/accounts/'.$id, $data + ['opt_in' => true])->assertSessionHasErrors('consent');
        $this->post('/admin/marketing/accounts/'.$id, $data + ['opt_in' => true, 'consent' => 'Web form 2026-12-12'])->assertSessionHasNoErrors();
        $this->assertSame('info@example.org', Account::eligible()->firstOrFail()->email);
        $this->get('/admin/marketing/prospects?stage=Eligible')->assertOk();
    }

    public function test_safe_launch_and_unsubscribe(): void
    {
        $this->admin();
        Queue::fake();
        $person = Account::create(['company' => 'Hotel', 'kind' => 'prospects', 'stage' => 'Qualified', 'email' => 'info@example.org', 'consented_at' => now(), 'consent' => 'Signup']);
        $draft = ['title' => 'Welcome', 'channel' => 'Email', 'subject' => 'Hi {company}', 'body' => 'Let us help with {need}'];
        $this->post('/admin/marketing/campaigns', array_replace($draft, ['subject' => '{invalid}']))->assertSessionHasErrors('subject');
        $this->post('/admin/marketing/campaigns', $draft)->assertSessionHasNoErrors();
        $campaign = Campaign::firstOrFail();
        $launch = '/admin/marketing/campaigns/'.$campaign->id.'/launch';
        $payload = ['ids' => [$person->id], 'confirm' => true, 'version' => $campaign->version, 'reviews' => [$person->id => $person->reviewVersion(new Business)]];
        $this->post($launch, $payload)->assertSessionHasErrors('launch');
        config(['marketing.live' => true, 'mail.default' => 'smtp']);
        $this->post($launch, $payload)->assertSessionHasErrors('audience');
        $this->assertNull($campaign->fresh()->launched_at);
        $person->update(['need' => 'design']);
        $this->post($launch, $payload)->assertSessionHasErrors('launch');
        $payload['reviews'][$person->id] = $person->reviewVersion(new Business);
        $this->post($launch, $payload)->assertSessionHasNoErrors();
        $this->post($launch, $payload)->assertSessionHasErrors('launch');
        Queue::assertPushed(SendOutreach::class, 1);
        $item = Delivery::sole();
        $this->assertSame('Hi Hotel', $item->subject);
        $this->get('/unsubscribe/'.$item->token)->assertOk();
        $this->assertSame(1, Account::eligible()->count());
        $this->post('/unsubscribe/'.$item->token)->assertOk();
        $this->assertSame(0, Account::eligible()->count());
        Mail::shouldReceive('raw')->never();
        (new SendOutreach($item->id))->handle();
        $this->assertSame('skipped', $item->fresh()->status);
    }

    public function test_mcp_drafts_and_context(): void
    {
        $this->admin();
        $tool = new CreateMarketingDraft;
        $this->assertArrayHasKey('inputSchema', $tool->toArray());
        $tool->handle(new Request(['title' => 'Summer', 'channel' => 'Ad', 'subject' => 'For {company}', 'body' => 'Hello']));
        $this->assertDatabaseHas('campaigns', ['title' => 'Summer', 'launched_at' => null]);
        $response = (new MarketingContext)->handle(new Request);
        $this->assertInstanceOf(Response::class, $response);
        $this->assertDatabaseCount('deliveries', 0);
    }

    public function test_database_queue_and_single_submission_using_memory_transport(): void
    {
        $this->admin();
        config(['queue.default' => 'database', 'marketing.live' => true, 'mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'array']);
        $person = Account::create(['kind' => 'prospects', 'company' => 'One', 'stage' => 'Qualified', 'email' => 'one@example.org', 'consent' => 'Form', 'consented_at' => now()]);
        $campaign = Campaign::create(['title' => 'Demo', 'channel' => 'Email', 'subject' => 'For {company}', 'body' => 'Hi']);
        $this->get('/admin/marketing/campaigns')->assertOk()->assertViewHas('page', function ($page) use (&$audience) {
            $audience = $page['props']['audience'];

            return count($audience) === 1;
        });
        $this->post('/admin/marketing/campaigns/'.$campaign->id.'/launch', ['ids' => [$person->id], 'confirm' => true, 'version' => $campaign->version, 'reviews' => [$person->id => data_get($audience, '0.review')]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('jobs', 1);
        $delivery = Delivery::sole();
        $job = new SendOutreach($delivery->id);
        $job->handle();
        $job->handle();
        $this->assertSame('accepted', $delivery->fresh()->status);
        $mail = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('For One',$mail->getSubject());
        $this->assertStringContainsString(route('unsubscribe',$delivery->token),$mail->getTextBody());
    }
}
