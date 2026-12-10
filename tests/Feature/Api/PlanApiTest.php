<?php

namespace Tests\Feature\Api;

class PlanApiTest extends ApiTestCase
{
    public function test_visitors_see_only_public_active_plans(): void
    {
        $public = $this->plan('public');
        $this->plan('members');
        $this->plan('assigned');
        $this->plan('public', ['is_active' => false]);

        $this->api('GET', 'plans')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $public->id)
            ->assertJsonPath('data.0.items', [['week' => 1, 'day' => 1, 'workout_id' => $public->items->first()->workout_id]])
            ->assertJsonMissingPath('data.0.workouts');
    }

    public function test_riders_also_see_members_plans_and_plans_assigned_to_them_or_their_group(): void
    {
        $rider = $this->rider('pending');
        $public = $this->plan('public');
        $members = $this->plan('members');
        $mine = $this->plan('assigned');
        $ourGroup = $this->plan('assigned');
        $someoneElse = $this->plan('assigned');

        $this->assign($mine, ['rider_id' => $rider->id]);
        $this->assign($ourGroup, ['group_id' => $this->group($rider)->id]);
        $this->assign($someoneElse, ['rider_id' => $this->rider()->id]);

        $ids = collect($this->api('GET', 'plans', [], $rider)->assertOk()->json('data'))->pluck('id')->all();

        $this->assertEqualsCanonicalizing([$public->id, $members->id, $mine->id, $ourGroup->id], $ids);
    }

    public function test_a_plan_comes_with_its_workouts(): void
    {
        $plan = $this->plan('public');
        $workout = $plan->items->first()->workout;

        $this->api('GET', "plans/{$plan->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $plan->id)
            ->assertJsonCount(1, 'data.workouts')
            ->assertJsonPath('data.workouts.0.id', $workout->id)
            ->assertJsonPath('data.workouts.0.total_seconds', 2700)
            ->assertJsonPath('data.workouts.0.steps', $workout->steps);
    }

    public function test_a_hidden_plan_is_not_found(): void
    {
        $members = $this->plan('members');

        $this->api('GET', "plans/{$members->id}")->assertNotFound()->assertJsonPath('reason', 'not_found');
        $this->api('GET', 'plans/99999')->assertNotFound();
        $this->api('GET', "plans/{$members->id}", [], $this->rider())->assertOk();
    }
}
