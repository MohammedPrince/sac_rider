<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A one-time sign-in code for the rider app. Only the hash is stored. */
class OtpCode extends Model
{
    public const TTL_SECONDS = 300;

    public const RESEND_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    protected $table = 'tbl_otp_codes';

    protected $fillable = ['phone', 'code_hash', 'attempts', 'expires_at'];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function isSpent(): bool
    {
        return $this->expires_at->isPast() || $this->attempts >= self::MAX_ATTEMPTS;
    }
}
