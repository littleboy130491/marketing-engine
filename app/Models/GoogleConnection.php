<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleConnection extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['refresh_token'];

    protected $casts = ['refresh_token' => 'encrypted'];

    public static function replace(array $values): self
    {
        $connection = self::firstOrNew();
        $connection->fill($values + ['refresh_token' => null, 'error' => null])->save();

        return $connection;
    }
}
