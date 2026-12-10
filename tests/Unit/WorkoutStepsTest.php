<?php

namespace Tests\Unit;

use App\Support\Training;
use App\Support\WorkoutSteps;
use Tests\TestCase;

class WorkoutStepsTest extends TestCase
{
    public function test_repeats_count_toward_total_time(): void
    {
        $steps = WorkoutSteps::normalize(json_encode([
            ['kind' => 'warmup', 'duration' => 600, 'low' => 50, 'high' => 65],
            ['kind' => 'repeat', 'times' => 3, 'steps' => [
                ['kind' => 'interval', 'duration' => 600, 'low' => 76, 'high' => 90],
                ['kind' => 'recovery', 'duration' => 180, 'low' => 50, 'high' => 55],
            ]],
            ['kind' => 'cooldown', 'duration' => 660, 'low' => 45, 'high' => 55],
        ]));

        $this->assertSame(3600, WorkoutSteps::totalSeconds($steps));
        $this->assertCount(8, WorkoutSteps::flatten($steps));
    }

    public function test_targets_turn_into_watts_and_effort(): void
    {
        $this->assertSame([118, 140], Training::watts(155, 76, 90));
        $this->assertSame('5–6', Training::rpeFor(76, 90));
    }

    public function test_bad_steps_are_rejected(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);

        WorkoutSteps::normalize(json_encode([['kind' => 'interval', 'duration' => 60, 'low' => 90, 'high' => 60]]));
    }
}
