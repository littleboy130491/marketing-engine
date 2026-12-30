<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Insight extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['links' => 'array', 'additional_fields' => 'array'];
}
