<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlanItem;
use App\Models\Workout;
use App\Support\WorkoutSteps;
use Illuminate\Database\Seeder;

/**
 * Starter workout library and the "8 weeks to more power" plan from the product plan.
 * Targets are % of threshold. Adds only what is missing (matched by English title).
 */
class TrainingSeeder extends Seeder
{
    public function run(): void
    {
        $s = fn(string $kind, float $minutes, int $low, int $high, string $en = '', string $ar = '') => [
            'kind' => $kind, 'duration' => (int) round($minutes * 60), 'low' => $low, 'high' => $high, 'cue_en' => $en, 'cue_ar' => $ar,
        ];
        $repeat = fn(int $times, array ...$steps) => ['kind' => 'repeat', 'times' => $times, 'steps' => $steps];

        $workouts = [
            'test' => ['20-min GPS test', 'اختبار GPS لمدة 20 دقيقة', 'test', 'public', [
                $s('warmup', 10, 50, 65, 'Easy spin, raise cadence', 'دوران سهل، ارفع الإيقاع'),
                $repeat(3, $s('interval', 1, 100, 110, 'Short opener', 'فتح قصير'), $s('recovery', 1, 50, 55)),
                $s('recovery', 5, 50, 55, 'Get to your flat test loop', 'اذهب إلى مسار الاختبار المستوي'),
                $s('interval', 20, 95, 105, 'Steady all-out 20 minutes, out and back', 'أقصى جهد ثابت لمدة 20 دقيقة، ذهاباً وإياباً'),
                $s('cooldown', 10, 45, 55, 'Easy to finish', 'سهل حتى النهاية'),
            ]],
            'endurance' => ['Endurance 60 min', 'تحمّل 60 دقيقة', 'endurance', 'public', [
                $s('warmup', 10, 50, 65),
                $s('free', 45, 56, 75, 'Conversation pace', 'وتيرة تسمح بالحديث'),
                $s('cooldown', 5, 45, 55),
            ]],
            'spinups' => ['Endurance + spin-ups', 'تحمّل + دورات سريعة', 'endurance', 'members', [
                $s('warmup', 10, 50, 65),
                $s('free', 15, 56, 75),
                $repeat(6, $s('interval', 0.5, 90, 105, 'Fast cadence, stay seated', 'إيقاع سريع، ابقَ جالساً'), $s('recovery', 2.5, 56, 70)),
                $s('cooldown', 5, 45, 55),
            ]],
            'tempo' => ['Tempo 3 × 10 min', 'تمبو 3 × 10 دقائق', 'tempo', 'public', [
                $s('warmup', 10, 50, 65, 'Easy spin, raise cadence', 'دوران سهل، ارفع الإيقاع'),
                $repeat(3, $s('interval', 10, 76, 90, 'Steady, short sentences only', 'ثابت، جمل قصيرة فقط'), $s('recovery', 3, 50, 55, 'Spin easy, drink', 'دوران سهل، اشرب')),
                $s('cooldown', 11, 45, 55, 'Easy to finish', 'سهل حتى النهاية'),
            ]],
            'sweetspot' => ['Sweet spot 3 × 12 min', 'Sweet spot 3 × 12 دقيقة', 'sweet_spot', 'members', [
                $s('warmup', 10, 50, 65),
                $repeat(3, $s('interval', 12, 88, 94, 'Hard but steady', 'صعب لكن ثابت'), $s('recovery', 4, 50, 55)),
                $s('cooldown', 8, 45, 55),
            ]],
            'vo2' => ['VO2max 5 × 3 min', 'VO2max 5 × 3 دقائق', 'vo2max', 'members', [
                $s('warmup', 15, 50, 65),
                $repeat(5, $s('interval', 3, 106, 120, 'Very hard, no talking', 'صعب جداً، دون كلام'), $s('recovery', 3, 50, 55)),
                $s('cooldown', 10, 45, 55),
            ]],
            'threshold' => ['Threshold 3 × 15 min', 'عتبة 3 × 15 دقيقة', 'threshold', 'members', [
                $s('warmup', 15, 50, 65),
                $repeat(3, $s('interval', 15, 95, 105, 'At threshold, a few words only', 'عند العتبة، كلمات قليلة فقط'), $s('recovery', 5, 50, 55)),
                $s('cooldown', 10, 45, 55),
            ]],
            'recovery' => ['Recovery spin 40 min', 'دوران استشفاء 40 دقيقة', 'recovery', 'public', [
                $s('free', 40, 45, 55, 'Very easy, legs only', 'سهل جداً، الأرجل فقط'),
            ]],
            'group' => ['Club group ride 90 min', 'ركوب جماعي للنادي 90 دقيقة', 'group_ride', 'members', [
                $s('free', 90, 56, 75, 'Ride with the club, stay in the group', 'اركب مع النادي وابقَ ضمن المجموعة'),
            ]],
            'openers' => ['Openers 45 min', 'تمارين فتح 45 دقيقة', 'threshold', 'members', [
                $s('warmup', 15, 50, 65),
                $repeat(3, $s('interval', 1, 106, 115, 'Sharp, then easy', 'حاد ثم سهل'), $s('recovery', 4, 50, 55)),
                $s('free', 15, 56, 70),
            ]],
        ];

        $ids = [];
        foreach ($workouts as $key => [$en, $ar, $type, $visibility, $steps]) {
            $workout = Workout::firstOrCreate(['title_en' => $en], [
                'title_ar' => $ar,
                'type' => $type,
                'visibility' => $visibility,
                'steps' => $steps,
                'total_seconds' => WorkoutSteps::totalSeconds($steps),
                'is_active' => true,
            ]);
            $ids[$key] = $workout->id;
        }

        if (Plan::where('title_en', '8 weeks to more power')->exists()) {
            return;
        }

        $plan = Plan::create([
            'title_en' => '8 weeks to more power',
            'title_ar' => '8 أسابيع لقوة أكبر',
            'description_en' => 'Build your threshold with tempo and sweet-spot work. Made for riders with only a phone; uses heart rate or power if you have them.',
            'description_ar' => 'ارفع عتبتك بتمارين التمبو والـ Sweet spot. مصممة لمن يملك هاتفاً فقط، وتستخدم نبض القلب أو القدرة إن توفرت.',
            'level' => 'beginner',
            'weeks' => 8,
            'rides_per_week' => '3–4',
            'equipment' => 'phone',
            'visibility' => 'public',
            'is_active' => true,
        ]);

        // week => [day (1 = Mon) => workout key]
        $calendar = [
            1 => [2 => 'test', 4 => 'endurance', 6 => 'endurance'],
            2 => [2 => 'endurance', 4 => 'spinups', 6 => 'endurance'],
            3 => [2 => 'tempo', 4 => 'endurance', 6 => 'endurance'],
            4 => [2 => 'recovery', 4 => 'recovery', 6 => 'recovery'],
            5 => [2 => 'sweetspot', 4 => 'vo2', 5 => 'recovery', 6 => 'group'],
            6 => [2 => 'sweetspot', 4 => 'vo2', 6 => 'group'],
            7 => [2 => 'threshold', 4 => 'vo2', 6 => 'group'],
            8 => [2 => 'openers', 4 => 'recovery', 6 => 'test'],
        ];

        foreach ($calendar as $week => $days) {
            foreach ($days as $day => $key) {
                PlanItem::create(['plan_id' => $plan->id, 'week' => $week, 'day' => $day, 'workout_id' => $ids[$key]]);
            }
        }
    }
}
