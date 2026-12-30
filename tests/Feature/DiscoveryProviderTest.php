<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DiscoveryProviderTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/admin/marketing/discover';

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate('Super Admin')));
        config(['marketing.tavily' => 'secret-tvly', 'marketing.firecrawl' => 'secret-fc']);
        Http::preventStrayRequests();
    }

    public function test_select_tavily_for_search_and_page_reading(): void
    {
        Http::fake([
            'https://api.tavily.com/search' => Http::response(['results' => [
                ['url' => 'https://example.org', 'title' => 'Inn', 'content' => 'Bali hotel'],
                ['url' => 'javascript:void(0)'],
            ]]),
            'https://api.tavily.com/extract' => Http::response(['results' => [['raw_content' => '# Inn']]]),
        ]);
        $this->get(self::PATH)->assertDontSee('secret-tvly')->assertDontSee('secret-fc')
            ->assertViewHas('page', fn ($page) => $page['props']['available'] === ['firecrawl', 'tavily'] && isset($page['props']['statuses']['insights'], $page['props']['requiredFields']['content_ideas'], $page['props']['strategyFields']['insights']));
        $this->post(self::PATH, ['query' => 'Hotels', 'provider' => 'tavily'])
            ->assertSessionHas('results', [['website' => 'https://example.org', 'company' => 'Inn', 'evidence' => 'Bali hotel']]);
        $this->post(self::PATH, ['url' => 'https://example.org', 'provider' => 'tavily'])
            ->assertSessionHas('research', '# Inn');
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer secret-tvly') && ($r['query'] ?? null) === 'Hotels' && $r['search_depth'] === 'basic');
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer secret-tvly') && ($r['urls'] ?? null) === ['https://example.org'] && $r['extract_depth'] === 'basic');
        Http::assertSentCount(2);
    }

    public function test_unavailable_or_unknown_provider_is_rejected(): void
    {
        config(['marketing.tavily' => null]);
        Http::fake();
        foreach (['tavily', 'unknown'] as $provider) {
            $this->post(self::PATH, ['query' => 'Hotels', 'provider' => $provider])->assertSessionHasErrors('provider');
        }
        Http::assertNothingSent();
    }

    public function test_tavily_only_and_failed_page(): void
    {
        config(['marketing.firecrawl' => null]);
        Http::fake([
            'https://api.tavily.com/search' => Http::response(['results' => []]),
            'https://api.tavily.com/extract' => Http::response(['results' => [], 'failed_results' => [['error' => 'Unavailable']]]),
        ]);
        $this->post(self::PATH, ['query' => 'Hotels'])->assertSessionHas('results', []);
        $this->post(self::PATH, ['url' => 'https://example.org'])->assertSessionHasErrors('query');
        Http::assertSentCount(2);
    }
}
