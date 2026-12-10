<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A phone that receives push. Never log, serialise or show the FCM token. */
class RiderDevice extends Model
{
    public const PLATFORMS = ['android', 'ios'];

    protected $table = 'tbl_rider_devices';

    protected $fillable = ['rider_id', 'token_hash', 'fcm_token', 'platform', 'device_name', 'lang', 'is_active', 'last_used_at'];

    protected $hidden = ['fcm_token', 'token_hash'];

    protected function casts(): array
    {
        return [
            'fcm_token' => 'encrypted',
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class);
    }
}
