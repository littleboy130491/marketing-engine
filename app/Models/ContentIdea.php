<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentIdea extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['insight_id' => 'integer', 'links' => 'array', 'additional_fields' => 'array'];
}
