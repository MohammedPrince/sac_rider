<?php

namespace Tests\Feature\Api;

class RiderApiTest extends ApiTestCase
{
    public function test_main_data_has_the_rider_their_plan_and_announcements(): void
    {
        $rider = $this->rider('approved', ['weight_kg' => 72.5, 'ftp_watts' => 210, 'threshold_hr' => 168, 'max_hr' => 190]);
        $plan = $this->plan('public');
        $assignment = $this->assign($plan, ['rider_id' => $rider->id, 'start_date' => '2026-12-07']);
        $this->announcement(['title_en' => 'Saturday ride', 'event_at' => '2030-12-12 03:30:00', 'location' => 'Corniche']);

        $this->api('GET', 'rider/main-data', [], $rider)
            ->assertOk()
            ->assertJsonPath('data.rider', [
                'id' => $rider->id, 'full_name' => $rider->full_name, 'phone' => $rider->phone, 'status' => 'approved',
                'weight_kg' => 72.5, 'bike_type' => 'road', 'ftp_watts' => 210, 'threshold_hr' => 168, 'max_hr' => 190,
                'language' => 'ar',
            ])
            ->assertJsonPath('data.active_plan', [
                'assignment_id' => $assignment->id, 'plan_id' => $plan->id, 'start_date' => '2026-12-07', 'source' => 'self',
            ])
            ->assertJsonPath('data.announcements.0.title_en', 'Saturday ride')
            ->assertJsonPath('data.announcements.0.event_at', '2030-12-12T03:30:00Z');
    }

    public function test_a_whole_number_weight_is_sent_as_a_decimal_for_dart(): void
    {
        $this->assertStringContainsString(
            '"weight_kg":72.0',
            $this->api('GET', 'rider/profile', [], $this->rider('approved', ['weight_kg' => 72]))->getContent(),
        );
    }

    public function test_a_group_plan_given_by_a_coach_is_the_active_plan(): void
    {
        $rider = $this->rider();
        $assignment = $this->assign($this->plan('public'), [
            'group_id' => $this->group($rider)->id, 'assigned_by' => $this->admin()->id,
        ]);

        $this->api('GET', 'rider/main-data', [], $rider)
            ->assertJsonPath('data.active_plan.assignment_id', $assignment->id)
            ->assertJsonPath('data.active_plan.source', 'assigned');
    }

    public function test_no_plan_is_null(): void
    {
        $this->api('GET', 'rider/main-data', [], $this->rider('pending'))
            ->assertOk()->assertJsonPath('data.active_plan', null)->assertJsonPath('data.announcements', []);
    }

    public function test_the_rider_updates_the_training_profile_and_null_clears_a_value(): void
    {
        $rider = $this->rider('pending', ['ftp_watts' => 200, 'max_hr' => 190]);

        $this->api('PATCH', 'rider/profile', [
            'weight_kg' => 70.2, 'ftp_watts' => null, 'bike_type' => 'mtb', 'language' => 'en',
            // Read-only here: ignored.
            'full_name' => 'Hacker', 'phone' => '+249900000000',
        ], $rider)
            ->assertOk()
            ->assertJsonPath('data.weight_kg', 70.2)
            ->assertJsonPath('data.ftp_watts', null)
            ->assertJsonPath('data.max_hr', 190)
            ->assertJsonPath('data.bike_type', 'mtb')
            ->assertJsonPath('data.language', 'en')
            ->assertJsonPath('data.full_name', $rider->full_name)
            ->assertJsonPath('data.phone', $rider->phone);
    }

    public function test_profile_values_are_checked(): void
    {
        $this->api('PATCH', 'rider/profile', ['weight_kg' => 10, 'ftp_watts' => 900, 'bike_type' => 'scooter', 'language' => null], $this->rider())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['weight_kg', 'ftp_watts', 'bike_type', 'language']);
    }

    public function test_messages_follow_accept_language(): void
    {
        $this->api('PATCH', 'rider/profile', ['ftp_watts' => 900], $this->rider(), 'ar')
            ->assertJsonPath('message', __('api.errors.validation', [], 'ar'));
    }
}
