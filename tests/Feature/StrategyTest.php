<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Business;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StrategyTest extends TestCase
{
    use RefreshDatabase;

    private const ROOT = '/admin/marketing/';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate('Super Admin')));
    }

    public function test_planning_and_qualification(): void
    {
        $profile = ['name' => 'Desk', 'audience' => 'Hotels', 'offer' => 'Bookings', 'currency' => 'IDR', 'deal_value' => 500, 'revenue_goal' => 5000, 'entry_offer' => 'Review'];
        $this->post(self::ROOT.'business', $profile + ['close_rate' => 101])->assertSessionHasErrors('close_rate');
        $this->post(self::ROOT.'business', $profile + ['close_rate' => 25])->assertSessionHasNoErrors();
        $this->assertSame('Review', Business::sole()->entry_offer);
        $prospect = ['company' => 'Inn', 'kind' => 'prospects', 'stage' => 'Qualified', 'fit' => 'Strong', 'segment' => 'Hotels', 'need' => 'Direct bookings', 'pain' => 'Confirmed', 'timing' => 'Within 30 days', 'funding' => 'Available', 'next_action' => 'Review bookings', 'email' => 'buyer@example.org', 'opt_in' => true, 'consent' => 'Form 12/12/2026'];
        $this->post(self::ROOT.'accounts', $prospect)->assertSessionHasErrors('follow_up');
        $prospect['follow_up'] = '2027-01-05';
        $this->post(self::ROOT.'accounts', $prospect)->assertSessionHasNoErrors();
        $account = Account::sole();
        $this->assertSame('Identify the buyer', $account->recommendation);
        $this->get(self::ROOT.'overview')->assertOk()->assertViewHas('page', fn ($page) => data_get($page, 'props.actions.0.next_action') === 'Review bookings' && data_get($page, 'props.segments.0.segment') === 'Hotels');
        $this->post(self::ROOT.'accounts/'.$account->id, $prospect + ['authority' => 'Decision maker'])->assertSessionHasNoErrors();
        $this->assertSame('Prioritize conversation', $account->fresh()->recommendation);
        $this->assertSame(1, Account::eligible()->count());
        $account->update(['fit' => 'Mismatch']);
        $this->assertSame(0, Account::eligible()->count());
        $this->post(self::ROOT.'accounts', ['company' => 'Rival', 'kind' => 'competitors', 'pricing' => 'Monthly', 'counter_move' => 'Trial'])->assertSessionHasNoErrors();
        $this->get(self::ROOT.'competitors')->assertOk()->assertSee('Trial');
    }

    public function test_results_templates_and_targeting(): void
    {
        $draft = ['title' => 'Pilot', 'channel' => 'Email', 'subject' => 'For {company}', 'body' => '{entry_offer} · {cta}', 'cta' => 'Get started', 'segment' => 'Hotels', 'hypothesis' => 'Sell direct', 'metric' => 'Meetings', 'target' => 5];
        $this->post(self::ROOT.'campaigns', $draft)->assertSessionHasNoErrors();
        $campaign = Campaign::sole();
        $this->assertSame('Hotels', $campaign->segment);
        $person = Account::create(['company' => 'Shop', 'segment' => 'Retail', 'stage' => 'Qualified', 'kind' => 'prospects', 'email' => 'one@example.org', 'consented_at' => now()]);
        $business = Business::create(['entry_offer' => 'Audit']);
        $this->assertSame('Audit · Get started', $campaign->renderFor($person, $business)['body']);
        config(['marketing.live' => true, 'mail.default' => 'smtp']);
        $this->post(self::ROOT.'campaigns/'.$campaign->id.'/launch', ['version' => $campaign->version, 'confirm' => true, 'ids' => [$person->id], 'reviews' => [$person->id => $person->reviewVersion($business)]])->assertSessionHasErrors('launch');
        $this->assertNull($campaign->fresh()->launched_at);
        $campaign->update(['channel' => 'Ad']);
        $results = ['as_of' => '2026-12-30', 'spend' => 250, 'Qualified leads' => 15, 'Meetings' => 6, 'New customers' => 2];
        $this->post(self::ROOT.'campaigns/'.$campaign->id.'/outcomes', $results)->assertSessionHasNoErrors();
        $this->assertSame(6,$campaign->fresh()->outcomes['Meetings']);
    }
}
