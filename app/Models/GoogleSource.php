<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A Search Console property or Analytics property whose daily figures are kept. One of each is active. */
class GoogleSource extends Model
{
    public const SERVICES = ['search_console' => 'Search Console', 'analytics' => 'Google Analytics'];

    /** What can be asked per service, and the label each row then has. */
    public const REPORTS = [
        'search_console' => ['total' => null, 'query' => 'Search query', 'page' => 'Page'],
        'analytics' => ['total' => null, 'source' => 'Source / medium', 'landing' => 'Landing page', 'event' => 'Key event'],
    ];

    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean', 'synced_at' => 'datetime'];

    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }
}
