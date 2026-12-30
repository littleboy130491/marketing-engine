<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentIdea extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['insight_id' => 'integer', 'links' => 'array', 'additional_fields' => 'array'];

    public function insight(): BelongsTo
    {
        return $this->belongsTo(Insight::class);
    }
}
