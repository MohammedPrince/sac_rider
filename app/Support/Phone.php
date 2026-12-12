<?php

namespace App\Support;

/**
 * Sudanese mobile numbers. Stored and shown in the local form: 0 + 9 digits, starting 09 (Zain, MTN) or 01 (Sudani),
 * e.g. 0912345678. Accepted as typed: 0912345678, 912345678, +249912345678, 00249912345678, 249912345678,
 * with spaces or dashes.
 */
class Phone
{
    /** The stored form. */
    public const PATTERN = '/^0[19]\d{8}$/';

    /**
     * A Sudanese number in the local form, or a number outside Sudan in the international form (+393512345678):
     * members who live abroad. They sign in with email + password; SMS codes are for Sudanese numbers only.
     */
    public const ANY_PATTERN = '/^(0[19]\d{8}|\+(?!249)[1-9]\d{7,14})$/';

    /** normalize(), or a number outside Sudan as +digits (typed +39…, 0039…), or null. */
    public static function normalizeAny(?string $typed): ?string
    {
        $local = self::normalize($typed);
        if ($local !== null || $typed === null) {
            return $local;
        }

        $digits = preg_replace('/[\s\-().]/', '', trim($typed));
        if (str_starts_with($digits, '00')) {
            $digits = '+' . substr($digits, 2);
        }

        return preg_match(self::ANY_PATTERN, $digits) && str_starts_with($digits, '+') ? $digits : null;
    }

    /** The local form (0912345678), or null when it is not a Sudanese mobile number. */
    public static function normalize(?string $typed): ?string
    {
        if ($typed === null) {
            return null;
        }

        $digits = preg_replace('/[\s\-().]/', '', trim($typed));
        if (!preg_match('/^\+?\d+$/', $digits)) {
            return null;
        }
        $digits = ltrim($digits, '+');

        if (str_starts_with($digits, '00249')) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '249') && strlen($digits) === 12) {
            $digits = substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^[19]\d{8}$/', $digits) ? '0' . $digits : null;
    }

    /** +249912345678: for SMS providers that need the international form. */
    public static function international(string $local): string
    {
        return '+249' . substr($local, 1);
    }

    /** Puts the local form into the request when the typed number is valid; otherwise leaves it for the regex rule. */
    public static function normalizeInput(\Illuminate\Http\Request $request, string $field = 'phone'): void
    {
        $typed = $request->input($field);
        if (is_string($typed) && ($local = self::normalizeAny($typed)) !== null) {
            $request->merge([$field => $local]);
        }
    }
}
