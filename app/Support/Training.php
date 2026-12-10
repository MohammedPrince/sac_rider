<?php

namespace App\Support;

/**
 * Training vocabulary shared by the admin panel and (later) the mobile API:
 * workout types, step kinds and the zone table. Targets are stored as % of the
 * rider's threshold, then shown as watts, heart rate or effort (RPE) per rider.
 */
class Training
{
    public const WORKOUT_TYPES = [
        'endurance', 'tempo', 'sweet_spot', 'threshold', 'vo2max',
        'sprint', 'recovery', 'test', 'group_ride',
    ];

    public const STEP_KINDS = ['warmup', 'interval', 'recovery', 'cooldown', 'free'];

    public const VISIBILITIES = ['public', 'members', 'assigned'];

    public const LEVELS = ['beginner', 'intermediate', 'advanced'];

    public const EQUIPMENT = ['phone', 'heart_rate', 'power'];

    /**
     * Zone => [low % FTP, high % FTP, low % threshold HR, high % threshold HR, RPE].
     * Same table as the product plan.
     */
    public const ZONES = [
        'z1' => [0, 55, 0, 68, '1–2'],
        'z2' => [56, 75, 69, 83, '3–4'],
        'z3' => [76, 90, 84, 94, '5–6'],
        'ss' => [88, 94, 90, 97, '6–7'],
        'z4' => [91, 105, 95, 105, '7–8'],
        'z5' => [106, 120, 106, 120, '9'],
        'z6' => [121, 200, null, null, '10'],
    ];

    /** The zone a target band sits in, by its middle. */
    public static function zoneFor(int $low, int $high): string
    {
        $mid = ($low + $high) / 2;

        foreach (['z1', 'z2', 'z3', 'z4', 'z5'] as $zone) {
            if ($mid <= self::ZONES[$zone][1]) {
                return $zone;
            }
        }

        return 'z6';
    }

    /** "5–6" effort for a % FTP band. */
    public static function rpeFor(int $low, int $high): string
    {
        return self::ZONES[self::zoneFor($low, $high)][4];
    }

    /** Heart-rate band (% of threshold HR) matching a % FTP band. */
    public static function heartRateBand(int $low, int $high): ?array
    {
        $zone = self::ZONES[self::zoneFor($low, $high)];

        return $zone[2] === null ? null : [$zone[2], $zone[3]];
    }

    /** Watts for a rider with this FTP. */
    public static function watts(?int $ftp, int $low, int $high): ?array
    {
        if (!$ftp) {
            return null;
        }

        return [(int) round($ftp * $low / 100), (int) round($ftp * $high / 100)];
    }
}
