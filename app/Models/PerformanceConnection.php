<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The access to one provider. One company per installation, so one each. */
class PerformanceConnection extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['secret'];

    protected $casts = ['secret' => 'encrypted'];

    public static function for(string $provider): ?self
    {
        return self::where('provider', $provider)->first();
    }

    /** Connecting again replaces the access and keeps the figures. */
    public static function replace(string $provider, array $values): self
    {
        $connection = self::firstOrNew(['provider' => $provider]);
        $connection->fill($values + ['secret' => null, 'error' => null, 'expires_on' => null, 'missing' => null])->save();

        return $connection;
    }
}
