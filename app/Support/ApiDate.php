<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Dates for the rider API: ISO 8601 UTC with "Z", plain dates as YYYY-MM-DD. */
class ApiDate
{
    public static function dateTime(?DateTimeInterface $value): ?string
    {
        return $value ? Carbon::instance($value)->utc()->format('Y-m-d\TH:i:s\Z') : null;
    }

    public static function date(?DateTimeInterface $value): ?string
    {
        return $value ? Carbon::instance($value)->format('Y-m-d') : null;
    }
}
