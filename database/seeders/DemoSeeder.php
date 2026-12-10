<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Group;
use App\Models\Plan;
use App\Models\PlanAssignment;
use App\Models\Ride;
use App\Models\Rider;
use Illuminate\Database\Seeder;

/**
 * Test riders and groups for local development. Not part of DatabaseSeeder.
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Safe to run again: riders are matched by phone, groups by English name.
 * Every demo rider's password is "password".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Admin::query()->orderBy('id')->first();

        // [full_name, phone, city, gender, born, kg, bike, ftp, thr_hr, max_hr, lang, status]
        // Profiles cover the three target modes: power meter (FTP), HR strap (threshold HR), phone only (neither).
        $riders = [
            ['Mohammed Osman',    '+249912000001', 'Khartoum',  'male',   '1990-03-14', 72.0, 'road',   265, 168, 188, 'ar', 'approved'],
            ['Ahmed Elhassan',    '+249912000002', 'Omdurman',  'male',   '1985-07-02', 80.5, 'road',   290, 165, 182, 'en', 'approved'],
            ['Sara Abdelrahman',  '+249912000003', 'Bahri',     'female', '1996-11-20', 58.0, 'road',   190, 172, 192, 'ar', 'approved'],
            ['Khalid Ibrahim',    '+249912000004', 'Khartoum',  'male',   '1993-01-08', 68.5, 'mtb',    null, 170, 190, 'ar', 'approved'],
            ['Amna Yousif',       '+249912000005', 'Wad Madani','female', '1999-05-30', 55.0, 'hybrid', null, 175, 195, 'ar', 'approved'],
            ['Omer Babiker',      '+249912000006', 'Port Sudan','male',   '1988-09-12', 77.0, 'road',   null, null, null, 'en', 'approved'],
            ['Hiba Mustafa',      '+249912000007', 'Khartoum',  'female', '2001-02-17', 61.5, 'hybrid', null, null, null, 'ar', 'approved'],
            ['Yasir Abdalla',     '+249912000008', 'Kassala',   'male',   '1995-12-03', 70.0, 'road',   240, 166, 186, 'ar', 'approved'],
            ['Mazin Hamid',       '+249912000009', 'Omdurman',  'male',   '2000-04-25', 66.0, 'road',   null, null, null, 'ar', 'pending'],
            ['Rania Salih',       '+249912000010', 'Bahri',     'female', '1997-08-09', 57.5, 'mtb',    null, 171, 191, 'en', 'pending'],
            ['Tarig Elamin',      '+249912000011', 'Atbara',    'male',   '1992-06-16', 84.0, 'other',  null, null, null, 'ar', 'pending'],
            ['Nada Kamal',        '+249912000012', 'Khartoum',  'female', '1994-10-01', 63.0, 'road',   null, null, null, 'ar', 'rejected'],
            ['Hassan Musa',       '+249912000013', 'El Obeid',  'male',   '1987-03-27', 75.0, 'road',   250, 162, 180, 'en', 'suspended'],
        ];

        $made = [];
        foreach ($riders as $i => [$name, $phone, $city, $gender, $born, $kg, $bike, $ftp, $thr, $max, $lang, $status]) {
            $rider = Rider::withTrashed()->firstOrNew(['phone' => $phone]);
            $rider->fill([
                'full_name' => $name,
                'email' => 'rider' . ($i + 1) . '@sac.test',
                'city' => $city,
                'gender' => $gender,
                'birth_date' => $born,
                'weight_kg' => $kg,
                'bike_type' => $bike,
                'ftp_watts' => $ftp,
                'threshold_hr' => $thr,
                'max_hr' => $max,
                'language' => $lang,
                'admin_note' => $status === 'rejected' ? 'Demo: duplicate account.' : ($status === 'suspended' ? 'Demo: suspended for testing.' : null),
            ]);
            $rider->forceFill([
                'password' => 'password',
                'status' => $status,
                'approved_by' => $status === 'approved' ? $admin?->id : null,
                'approved_at' => $status === 'approved' ? now()->subDays(30 - $i) : null,
                'deleted_at' => null,
            ])->save();

            $made[$phone] = $rider;
        }

        $groups = [
            ['Road Squad', 'فريق الطريق', 'Road riders training for power.',
                ['+249912000001', '+249912000002', '+249912000003', '+249912000008']],
            ['Beginners', 'المبتدئون', 'New riders building endurance.',
                ['+249912000004', '+249912000005', '+249912000006', '+249912000007']],
        ];

        foreach ($groups as [$en, $ar, $desc, $phones]) {
            $group = Group::withTrashed()->firstOrNew(['name_en' => $en]);
            $group->fill(['name_ar' => $ar, 'description' => $desc, 'coach_id' => $admin?->id, 'is_active' => true]);
            $group->deleted_at = null;
            $group->save();
            $group->riders()->syncWithoutDetaching(collect($phones)->map(fn ($p) => $made[$p]->id)->all());
        }

        // Give the Road Squad the starter plan, starting this Monday.
        $plan = Plan::query()->orderBy('id')->first();
        $road = Group::where('name_en', 'Road Squad')->first();
        if ($plan && $road && !PlanAssignment::where('plan_id', $plan->id)->where('group_id', $road->id)->exists()) {
            (new PlanAssignment)->forceFill([
                'plan_id' => $plan->id,
                'group_id' => $road->id,
                'start_date' => now()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->toDateString(),
                'assigned_by' => $admin?->id,
            ])->save();
        }

        $rides = $this->seedRides($made, $plan, $road);

        $this->command?->info(count($riders) . ' demo riders (password: "password"), 2 groups, ' . $rides . ' rides'
            . ($plan ? ", plan \"{$plan->title_en}\" assigned to Road Squad." : '.'));
    }

    /**
     * About 10 weeks of rides so the reports have something to show. Same rides on every run (fixed seed,
     * matched by client_ride_id). Power-meter riders have measured power, the others GPS estimates.
     * Omer never rode and Hiba stopped 3 weeks ago (both show under "Riders to check on").
     */
    private function seedRides(array $made, ?Plan $plan, ?Group $road): int
    {
        mt_srand(2026);
        $count = 0;
        // phone => [rides per week, average km, form trend per week (FTP x), stops riding N days ago]
        $habits = [
            '+249912000001' => [3, 42, 0.012, 0],
            '+249912000002' => [4, 55, 0.004, 0],
            '+249912000003' => [3, 35, 0.010, 0],
            '+249912000004' => [2, 28, 0.0, 0],
            '+249912000005' => [2, 22, 0.0, 0],
            '+249912000007' => [1, 18, 0.0, 21],
            '+249912000008' => [2, 45, -0.008, 0],
        ];

        foreach ($habits as $phone => [$perWeek, $km, $trend, $stopped]) {
            $rider = $made[$phone];
            $measured = (bool) $rider->ftp_watts;
            $baseFtp = $rider->ftp_watts ?: (int) round((float) $rider->weight_kg * 2.6);

            for ($week = 9; $week >= 0; $week--) {
                for ($n = 0; $n < $perWeek; $n++) {
                    $start = now()->startOfWeek(\Carbon\CarbonInterface::MONDAY)->subWeeks($week)->addDays(min(6, $n * 2 + mt_rand(0, 1)))->setTime(mt_rand(5, 7), mt_rand(0, 59));
                    if ($start->isFuture() || $start->gt(now()->subDays($stopped))) {
                        continue;
                    }

                    $distance = (int) round($km * mt_rand(70, 135) / 100 * 1000);
                    $speed = mt_rand(220, 310) / 10;
                    $seconds = (int) round($distance / ($speed / 3.6));
                    $form = $baseFtp * (1 + $trend * (9 - $week)) * mt_rand(96, 104) / 100;
                    $this->ride($rider, 'demo-' . $start->format('Ymd-Hi'), [
                        'title' => null,
                        'started_at' => $start,
                        'distance_m' => $distance,
                        'moving_seconds' => $seconds,
                        'avg_speed_kmh' => $speed,
                        'max_speed_kmh' => $speed + mt_rand(80, 160) / 10,
                        'is_indoor' => false,
                    ], $form, $measured);
                    $count++;
                }
            }
        }

        // Road Squad riders ride the plan sessions so far: Mohammed all of them, Ahmed and Sara most, Yasir none.
        $assignment = $plan && $road ? PlanAssignment::where('plan_id', $plan->id)->where('group_id', $road->id)->first() : null;
        if ($assignment) {
            // Plan rides are rebuilt each run (the plan's dates move with the assignment).
            Ride::withTrashed()->where('client_ride_id', 'like', 'demo-plan-%')->forceDelete();
            $monday = $assignment->start_date->copy()->startOfWeek(\Carbon\CarbonInterface::MONDAY);
            foreach ($plan->items()->with('workout')->orderBy('week')->orderBy('day')->get() as $i => $item) {
                $date = $monday->copy()->addDays(($item->week - 1) * 7 + $item->day - 1)->setTime(18, 0);
                if ($date->isFuture()) {
                    continue;
                }
                foreach (['+249912000001' => 1, '+249912000002' => 2, '+249912000003' => 3] as $phone => $skipEvery) {
                    if ($skipEvery > 1 && $i % $skipEvery === 1) {
                        continue;
                    }
                    $rider = $made[$phone];
                    $seconds = (int) ($item->workout?->total_seconds ?: 3600);
                    $this->ride($rider, 'demo-plan-' . $date->format('Ymd') . '-' . $item->workout_id, [
                        'workout_id' => $item->workout_id,
                        'started_at' => $date,
                        'distance_m' => (int) ($seconds / 3600 * 30000),
                        'moving_seconds' => $seconds,
                        'avg_speed_kmh' => 30.0,
                        'is_indoor' => true,
                    ], (float) $rider->ftp_watts, true, 'trainer');
                    $count++;
                }
            }
        }

        return $count;
    }

    private function ride(Rider $rider, string $clientId, array $attrs, float $ftp, bool $measured, string $source = 'power_meter'): void
    {
        $seconds = $attrs['moving_seconds'];
        $share = [0.14, 0.42, 0.22, 0.13, 0.07, 0.02];
        $zones = array_map(fn($s) => (int) round($seconds * $s * mt_rand(70, 130) / 100), $share);
        $hasHr = $rider->threshold_hr !== null;

        Ride::withTrashed()->updateOrCreate(
            ['rider_id' => $rider->id, 'client_ride_id' => $clientId],
            $attrs + [
                'elapsed_seconds' => (int) round($seconds * 1.08),
                'avg_power' => (int) round($ftp * mt_rand(62, 74) / 100),
                'normalized_power' => (int) round($ftp * mt_rand(72, 82) / 100),
                'best_20min_power' => $seconds >= 1200 ? (int) round($ftp / 0.95 * mt_rand(90, 101) / 100) : null,
                'zone_seconds' => $zones,
                'power_source' => $measured ? $source : 'gps_estimate',
                'avg_hr' => $hasHr ? (int) round($rider->threshold_hr * mt_rand(82, 90) / 100) : null,
                'max_hr' => $hasHr ? (int) min($rider->max_hr ?? 195, round($rider->threshold_hr * mt_rand(102, 108) / 100)) : null,
                'avg_cadence' => $measured ? mt_rand(80, 92) : null,
                'deleted_at' => null,
            ]
        );
    }
}
