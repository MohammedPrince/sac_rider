<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A rider's Strava connection. Never log, serialise or send the tokens. */
class StravaLink extends Model
{
    protected $table = 'tbl_strava_links';

    protected $fillable = [
        'rider_id',
        'athlete_id',
        'athlete_name',
        'access_token',
        'refresh_token',
        'expires_at',
        'scope',
        'auto_upload',
    ];

    protected $hidden = ['access_token', 'refresh_token'];

    protected $attributes = ['auto_upload' => true];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_at' => 'datetime',
            'auto_upload' => 'boolean',
        ];
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class);
    }

    /** Refresh when the access token runs out within 5 minutes. */
    public function needsRefresh(): bool
    {
        return $this->expires_at->lte(now()->addMinutes(5));
    }
}
