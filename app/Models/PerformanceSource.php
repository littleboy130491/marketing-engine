<?php

namespace App\Models;

use App\Services\Google;
use App\Services\Meta;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A property, account or page whose daily figures are kept. One of each service is active. */
class PerformanceSource extends Model
{
    public const SERVICES = [
        'search_console' => 'Search Console', 'analytics' => 'Google Analytics', 'google_ads' => 'Google Ads',
        'meta_ads' => 'Meta Ads', 'instagram' => 'Instagram', 'facebook' => 'Facebook Page',
    ];

    /** Who is asked for what. */
    public const PROVIDERS = [
        'google' => ['search_console', 'analytics', 'google_ads'],
        'meta' => ['meta_ads', 'instagram', 'facebook'],
    ];

    /** Where one event came from. They need the name of the event. */
    public const EVENT_DETAILS = ['event_source' => 'Source / medium', 'event_page' => 'Landing page'];

    public const SOCIAL = ['instagram', 'facebook'];

    /** What can be asked per service, and the label each row then has. Posts are kept apart, see PerformancePost. */
    public const REPORTS = [
        'search_console' => ['total' => null, 'query' => 'Search query', 'page' => 'Page'],
        'analytics' => ['total' => null, 'source' => 'Source / medium', 'channel' => 'Channel', 'landing' => 'Landing page', 'device' => 'Device', 'city' => 'City', 'event' => 'Event', 'event_source' => null, 'event_page' => null],
        'google_ads' => ['total' => null, 'campaign' => 'Campaign', 'search_term' => 'Search term', 'keyword' => 'Keyword', 'conversion' => 'Conversion action'],
        'meta_ads' => ['total' => null, 'campaign' => 'Campaign', 'ad' => 'Ad', 'result' => 'Type of result', 'action' => 'Every action'],
        'instagram' => ['total' => null, 'post' => null],
        'facebook' => ['total' => null, 'post' => null],
    ];

    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'synced_at' => 'datetime'];

    public function posts(): HasMany
    {
        return $this->hasMany(PerformancePost::class, 'source_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    public function social(): bool
    {
        return in_array($this->service, self::SOCIAL, true);
    }

    public static function client(string $provider): Google|Meta
    {
        return app($provider === 'meta' ? Meta::class : Google::class);
    }

    public function provider(): string
    {
        return in_array($this->service, self::PROVIDERS['meta'], true) ? 'meta' : 'google';
    }
}
