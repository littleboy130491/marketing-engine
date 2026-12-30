<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A published post with its figures so far. */
class PerformancePost extends Model
{
    public const METRICS = ['views', 'reach', 'interactions', 'likes', 'comments', 'shares', 'saves', 'clicks'];

    protected $guarded = ['id'];

    protected $casts = ['published_at' => 'datetime'];
}
