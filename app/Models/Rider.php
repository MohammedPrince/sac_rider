<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;

class Rider extends Model
{
    use SoftDeletes, LogsActivity, HasApiTokens;

    public const STATUSES = ['pending', 'approved', 'rejected', 'suspended'];

    public const BIKE_TYPES = ['road', 'mtb', 'hybrid', 'other'];

    protected $table = 'tbl_riders';

    protected $fillable = [
        'full_name',
        'phone',
        'email',
        'city',
        'gender',
        'birth_date',
        'weight_kg',
        'bike_type',
        'ftp_watts',
        'threshold_hr',
        'max_hr',
        'language',
        'admin_note',
        'member_code',
    ];

    /** A setup code (first sign-in or password reset) works this many days. */
    public const SETUP_CODE_DAYS = 7;

    /** Wrong tries before the setup code stops working. */
    public const SETUP_CODE_MAX_ATTEMPTS = 5;

    protected $hidden = ['password', 'setup_code_hash'];

    /** Phones are kept in the local form (0912345678), however they were typed. */
    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone'] = \App\Support\Phone::normalizeAny($value) ?? $value;
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'app_enabled' => 'boolean',
            'setup_code_expires_at' => 'datetime',
            'birth_date' => 'date',
            'weight_kg' => 'decimal:1',
            'approved_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'tbl_group_rider')->withTimestamps();
    }

    public function rides(): HasMany
    {
        return $this->hasMany(Ride::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PlanAssignment::class);
    }

    public function stravaLink(): HasOne
    {
        return $this->hasOne(StravaLink::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(RiderDevice::class);
    }

    public function inbox(): HasMany
    {
        return $this->hasMany(RiderNotification::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    /** Rejected or suspended riders cannot sign in to the app. */
    public function isBlocked(): bool
    {
        return in_array($this->status, ['rejected', 'suspended'], true);
    }

    /** A setup code that can still be used (not expired, not spent by wrong tries). */
    public function hasSetupCode(): bool
    {
        return $this->setup_code_hash !== null
            && $this->setup_code_expires_at?->isFuture()
            && $this->setup_code_attempts < self::SETUP_CODE_MAX_ATTEMPTS;
    }

    /** @return int[] ids of the rider's groups (for plans and announcements). */
    public function groupIds(): array
    {
        return $this->groups()->pluck('tbl_groups.id')->all();
    }

    /** Watts per kilogram, when weight and FTP are known. */
    public function wattsPerKg(): ?float
    {
        return $this->ftp_watts && $this->weight_kg > 0
            ? round($this->ftp_watts / (float) $this->weight_kg, 2)
            : null;
    }
}
