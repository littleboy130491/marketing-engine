<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['additional_fields' => 'array', 'links' => 'array'];
}
