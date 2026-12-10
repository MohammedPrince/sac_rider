<?php

namespace Tests\Feature\Api;

use App\Models\Admin;
use App\Models\Announcement;
use App\Models\Group;
use App\Models\Plan;
use App\Models\PlanAssignment;
use App\Models\Rider;
use App\Models\Workout;
use App\Support\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected FakeSms $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = new FakeSms();
        $this->app->instance(SmsSender::class, $this->sms);
    }

    protected function api(string $method, string $uri, array $data = [], ?Rider $as = null, string $lang = 'en')
    {
        // The test app keeps guards between requests; each request must resolve its own token.
        $this->app['auth']->forgetGuards();

        $headers = ['Accept' => 'application/json', 'Accept-Language' => $lang];
        if ($as) {
            $headers['Authorization'] = 'Bearer ' . $as->createToken('mobile')->plainTextToken;
        }

        return $this->json($method, '/api/v1/' . ltrim($uri, '/'), $data, $headers);
    }

    protected function rider(string $status = 'approved', array $attrs = []): Rider
    {
        static $n = 0;
        $n++;

        $rider = new Rider();
        $rider->forceFill($attrs + [
            'full_name' => "Test Rider {$n}",
            'phone' => '+2499120' . str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'bike_type' => 'road',
            'language' => 'ar',
            'status' => $status,
        ])->save();

        return $rider->refresh();
    }

    protected function admin(): Admin
    {
        $admin = new Admin();
        $admin->forceFill(['name' => 'Coach', 'username' => 'coach' . uniqid(), 'password' => 'secret', 'role' => 'coach'])->save();

        return $admin;
    }

    protected function workout(array $attrs = []): Workout
    {
        $workout = new Workout();
        $workout->forceFill($attrs + [
            'title_en' => 'Endurance 45',
            'title_ar' => 'تحمل 45',
            'type' => 'endurance',
            'visibility' => 'members',
            'steps' => [['kind' => 'steady', 'duration' => 2700, 'low' => 56, 'high' => 75, 'cue_en' => '', 'cue_ar' => '']],
            'total_seconds' => 2700,
        ])->save();

        return $workout;
    }

    protected function plan(string $visibility = 'public', array $attrs = [], ?Workout $workout = null): Plan
    {
        $plan = new Plan();
        $plan->forceFill($attrs + [
            'title_en' => "Plan {$visibility}",
            'title_ar' => 'خطة',
            'weeks' => 2,
            'visibility' => $visibility,
            'is_active' => true,
        ])->save();

        $workout ??= $this->workout();
        $plan->items()->create(['week' => 1, 'day' => 1, 'workout_id' => $workout->id]);

        return $plan;
    }

    protected function group(Rider ...$riders): Group
    {
        $group = Group::create(['name_en' => 'Group ' . uniqid(), 'name_ar' => 'مجموعة']);
        $group->riders()->attach(array_map(fn($r) => $r->id, $riders));

        return $group;
    }

    protected function assign(Plan $plan, array $attrs): PlanAssignment
    {
        $assignment = new PlanAssignment();
        $assignment->forceFill($attrs + ['plan_id' => $plan->id, 'start_date' => '2026-12-07'])->save();

        return $assignment;
    }

    protected function announcement(array $attrs = []): Announcement
    {
        $item = new Announcement();
        $item->forceFill($attrs + ['title_en' => 'News', 'title_ar' => 'خبر', 'is_published' => true])->save();

        return $item;
    }
}

/** Captures sign-in codes instead of sending them. */
class FakeSms implements SmsSender
{
    public array $sent = [];

    public function send(string $phone, string $message): void
    {
        $this->sent[] = ['phone' => $phone, 'message' => $message];
    }

    public function lastCode(): ?string
    {
        $last = end($this->sent);

        return $last && preg_match('/\b(\d{6})\b/', $last['message'], $m) ? $m[1] : null;
    }
}
