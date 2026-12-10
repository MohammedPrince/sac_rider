<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/**
 * Reads, checks and measures a workout's steps.
 *
 * Stored shape (tbl_workouts.steps):
 *   [{"kind":"warmup","duration":600,"low":50,"high":65,"cue_en":"","cue_ar":""},
 *    {"kind":"repeat","times":3,"steps":[{...},{...}]}]
 * duration is in seconds; low/high are % of threshold. One level of repeat only.
 */
class WorkoutSteps
{
    public const MAX_STEPS = 60;

    /** Clean steps from the builder's JSON, or throw a validation error on "steps". */
    public static function normalize(?string $json): array
    {
        $raw = json_decode((string) $json, true);

        if (!is_array($raw) || $raw === []) {
            self::fail(__('admin.workouts.errors.no_steps'));
        }

        $steps = [];
        $count = 0;

        foreach ($raw as $item) {
            if (($item['kind'] ?? null) === 'repeat') {
                $times = (int) ($item['times'] ?? 0);
                $children = array_map(fn($child) => self::step($child), (array) ($item['steps'] ?? []));

                if ($times < 2 || $times > 30) {
                    self::fail(__('admin.workouts.errors.repeat_times'));
                }
                if ($children === []) {
                    self::fail(__('admin.workouts.errors.empty_repeat'));
                }

                $count += count($children) * $times;
                $steps[] = ['kind' => 'repeat', 'times' => $times, 'steps' => $children];
            } else {
                $count++;
                $steps[] = self::step($item);
            }
        }

        if ($count > self::MAX_STEPS) {
            self::fail(__('admin.workouts.errors.too_many', ['max' => self::MAX_STEPS]));
        }

        return $steps;
    }

    /** Total length in seconds, repeats counted. */
    public static function totalSeconds(array $steps): int
    {
        $total = 0;

        foreach ($steps as $step) {
            if (($step['kind'] ?? null) === 'repeat') {
                $total += self::totalSeconds($step['steps'] ?? []) * (int) ($step['times'] ?? 1);
            } else {
                $total += (int) ($step['duration'] ?? 0);
            }
        }

        return $total;
    }

    /** Repeats unrolled into one flat list, for charts and the app's player. */
    public static function flatten(array $steps): array
    {
        $flat = [];

        foreach ($steps as $step) {
            if (($step['kind'] ?? null) === 'repeat') {
                for ($i = 0; $i < (int) $step['times']; $i++) {
                    array_push($flat, ...self::flatten($step['steps'] ?? []));
                }
            } else {
                $flat[] = $step;
            }
        }

        return $flat;
    }

    private static function step(mixed $item): array
    {
        if (!is_array($item)) {
            self::fail(__('admin.workouts.errors.bad_step'));
        }

        $kind = $item['kind'] ?? '';
        $duration = (int) ($item['duration'] ?? 0);
        $low = (int) ($item['low'] ?? 0);
        $high = (int) ($item['high'] ?? 0);

        if (!in_array($kind, Training::STEP_KINDS, true)) {
            self::fail(__('admin.workouts.errors.bad_step'));
        }
        if ($duration < 10 || $duration > 4 * 3600) {
            self::fail(__('admin.workouts.errors.duration'));
        }
        if ($low < 30 || $high > 200 || $low > $high) {
            self::fail(__('admin.workouts.errors.target'));
        }

        return [
            'kind' => $kind,
            'duration' => $duration,
            'low' => $low,
            'high' => $high,
            'cue_en' => mb_substr(trim((string) ($item['cue_en'] ?? '')), 0, 120),
            'cue_ar' => mb_substr(trim((string) ($item['cue_ar'] ?? '')), 0, 120),
        ];
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['steps' => $message]);
    }
}
