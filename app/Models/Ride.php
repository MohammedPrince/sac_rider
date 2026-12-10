<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A ride recorded by the mobile app. */
class Ride extends Model
{
    use SoftDeletes;

    protected $table = 'tbl_rides';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'is_indoor' => 'boolean',
            'zone_seconds' => 'array',
            'avg_speed_kmh' => 'decimal:2',
            'max_speed_kmh' => 'decimal:2',
        ];
    }

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Rider::class);
    }

    public function workout(): BelongsTo
    {
        return $this->belongsTo(Workout::class);
    }

    public function distanceKm(): float
    {
        return round($this->distance_m / 1000, 1);
    }
}
