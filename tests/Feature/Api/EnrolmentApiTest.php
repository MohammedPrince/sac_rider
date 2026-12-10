<?php

namespace Tests\Feature\Api;

use App\Models\PlanAssignment;

class EnrolmentApiTest extends ApiTestCase
{
    public function test_an_approved_rider_starts_a_plan_and_a_new_one_replaces_it(): void
    {
        $rider = $this->rider();
        $first = $this->plan('public');
        $second = $this->plan('members');

        $this->api('POST', 'rider/enrolments', ['plan_id' => $first->id, 'start_date' => '2026-12-07'], $rider)
            ->assertCreated()
            ->assertJsonPath('data.plan_id', $first->id)
            ->assertJsonPath('data.start_date', '2026-12-07')
            ->assertJsonPath('data.source', 'self');

        $this->api('POST', 'rider/enrolments', ['plan_id' => $second->id, 'start_date' => '2026-12-14'], $rider)
            ->assertCreated()->assertJsonPath('data.plan_id', $second->id);

        $this->assertSame([$second->id], PlanAssignment::where('rider_id', $rider->id)->pluck('plan_id')->all());
    }

    public function test_a_coach_assignment_stays_when_the_rider_starts_a_plan(): void
    {
        $rider = $this->rider();
        $coachPlan = $this->assign($this->plan('public'), ['rider_id' => $rider->id, 'assigned_by' => $this->admin()->id]);

        $this->api('POST', 'rider/enrolments', ['plan_id' => $this->plan('public')->id, 'start_date' => '2026-12-07'], $rider)
            ->assertCreated();

        $this->assertNotNull($coachPlan->fresh());
    }

    public function test_pending_riders_cannot_start_a_plan(): void
    {
        $this->api('POST', 'rider/enrolments', ['plan_id' => $this->plan('public')->id, 'start_date' => '2026-12-07'], $this->rider('pending'))
            ->assertForbidden()
            ->assertJsonPath('reason', 'not_approved')
            ->assertJsonPath('message', __('api.errors.not_approved', [], 'en'));
    }

    public function test_a_plan_the_rider_cannot_see_is_not_found(): void
    {
        $hidden = $this->plan('assigned');

        $this->api('POST', 'rider/enrolments', ['plan_id' => $hidden->id, 'start_date' => '2026-12-07'], $this->rider())
            ->assertNotFound();
    }

    public function test_the_rider_stops_their_own_plan_but_not_a_coach_assignment(): void
    {
        $rider = $this->rider();
        $own = $this->assign($this->plan('public'), ['rider_id' => $rider->id]);
        $coach = $this->assign($this->plan('public'), ['group_id' => $this->group($rider)->id, 'assigned_by' => $this->admin()->id]);
        $other = $this->assign($this->plan('public'), ['rider_id' => $this->rider()->id]);

        $this->api('DELETE', "rider/enrolments/{$coach->id}", [], $rider)
            ->assertForbidden()->assertJsonPath('reason', 'assigned_by_coach');
        $this->api('DELETE', "rider/enrolments/{$other->id}", [], $rider)->assertNotFound();
        $this->api('DELETE', "rider/enrolments/{$own->id}", [], $rider)->assertOk()->assertExactJson(['data' => null]);

        $this->assertNull($own->fresh());
        $this->assertNotNull($coach->fresh());
    }
}
