<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Rider;

/** First sign-in with a setup code from the admin panel; admin password reset, suspend and delete. */
class RiderSetupTest extends ApiTestCase
{
    private function superAdmin(): Admin
    {
        $admin = new Admin();
        $admin->forceFill([
            'name' => 'Boss', 'username' => 'boss' . uniqid(), 'email' => uniqid() . '@sac.test',
            'password' => 'admin-pass-1', 'role' => 'super_admin', 'is_active' => true,
        ])->save();

        return $admin;
    }

    /** Presses "Make setup code" / "Reset password" and reads the code the page shows once. */
    private function makeSetupCode(Rider $rider): string
    {
        $response = $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.riders.reset-password', $rider->id))
            ->assertRedirect(route('admin.riders.show', $rider->id))
            ->assertSessionHas('success');

        $code = session('setup_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        return $code;
    }

    public function test_a_new_rider_sets_a_password_with_email_and_phone_number_only(): void
    {
        $rider = $this->rider('approved', ['email' => 'first@sac.test', 'phone' => '+249912345678']);

        $this->api('POST', 'rider/setup/check', ['email' => ' FIRST@sac.test ', 'phone' => '+249912345678'])
            ->assertOk()->assertExactJson(['data' => null]);

        $this->api('POST', 'rider/setup/password', [
            'email' => 'first@sac.test', 'phone' => '+249912345678', 'device_id' => 'phone-a',
            'password' => 'my-own-pass', 'password_confirmation' => 'my-own-pass',
        ])->assertOk()->assertJsonPath('data.rider.id', $rider->id);

        $this->api('POST', 'rider/login', ['email' => 'first@sac.test', 'password' => 'my-own-pass', 'device_id' => 'phone-a'])
            ->assertOk();

        // Once a password is set, email + phone can never replace it.
        $this->api('POST', 'rider/setup/password', [
            'email' => 'first@sac.test', 'phone' => '+249912345678',
            'password' => 'taken-over-1', 'password_confirmation' => 'taken-over-1',
        ])->assertUnprocessable()->assertJsonPath('reason', 'invalid_setup_phone');
        $this->api('POST', 'rider/login', ['email' => 'first@sac.test', 'password' => 'my-own-pass', 'device_id' => 'phone-a'])
            ->assertOk();
    }

    public function test_a_wrong_phone_an_unknown_email_and_a_set_password_get_the_same_answer(): void
    {
        $this->rider('approved', ['email' => 'a@sac.test', 'phone' => '+249912345678']);
        $this->rider('approved', ['email' => 'b@sac.test', 'phone' => '+249912345679', 'password' => 'has-pass-12']);

        foreach ([['a@sac.test', '+249900000000'], ['nobody@sac.test', '+249912345678'], ['b@sac.test', '+249912345679']] as [$email, $phone]) {
            $this->api('POST', 'rider/setup/check', ['email' => $email, 'phone' => $phone], null, 'ar')
                ->assertUnprocessable()
                ->assertJsonPath('reason', 'invalid_setup_phone')
                ->assertJsonPath('errors.phone.0', __('api.errors.invalid_setup_phone', [], 'ar'));
        }
        // Two of phone, email and code are needed: an email alone gets the same answer.
        $this->api('POST', 'rider/setup/check', ['email' => 'a@sac.test'])
            ->assertUnprocessable()->assertJsonPath('reason', 'invalid_setup_phone');
        $this->api('POST', 'rider/setup/check', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['phone', 'email']);
    }

    public function test_five_wrong_phone_numbers_lock_the_setup_until_the_club_resets_it(): void
    {
        $rider = $this->rider('approved', ['email' => 'lock@sac.test', 'phone' => '+249912345678']);
        $rider->forceFill(['setup_code_attempts' => 5])->save(); // as after 5 wrong numbers

        $this->api('POST', 'rider/setup/check', ['email' => 'lock@sac.test', 'phone' => '+249912345678'])
            ->assertUnprocessable()->assertJsonPath('reason', 'invalid_setup_phone');

        $this->makeSetupCode($rider); // the club's "Reset password" clears the count
        $this->api('POST', 'rider/setup/check', ['email' => 'lock@sac.test', 'phone' => '+249912345678'])->assertOk();
    }

    public function test_a_new_rider_signs_in_the_first_time_with_the_setup_code_and_creates_a_password(): void
    {
        $rider = $this->rider('pending', ['email' => 'new@sac.test']);
        $code = $this->makeSetupCode($rider);

        $rider->refresh();
        $this->assertNotSame($code, $rider->setup_code_hash, 'The code is stored hashed.');
        $this->assertTrue($rider->setup_code_expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)));

        // The page shows it once.
        $this->get(route('admin.riders.show', $rider->id))->assertOk()->assertSee($code);
        $this->get(route('admin.riders.show', $rider->id))->assertOk()->assertDontSee($code);

        // Step 1: check (does not use the code up).
        $this->api('POST', 'rider/setup/check', ['email' => ' NEW@sac.test ', 'code' => $code])
            ->assertOk()->assertExactJson(['data' => null]);

        // Step 2: create the password; answers like login.
        $response = $this->api('POST', 'rider/setup/password', [
            'email' => 'new@sac.test', 'code' => $code, 'password' => 'my-own-pass', 'password_confirmation' => 'my-own-pass',
            'device_id' => 'phone-a',
        ])->assertOk()
            ->assertJsonPath('data.rider.id', $rider->id)
            ->assertJsonPath('data.rider.status', 'pending');
        $this->assertNotEmpty($response->json('data.token'));

        $rider->refresh();
        $this->assertNull($rider->setup_code_hash, 'The code is spent.');
        $this->assertNotNull($rider->last_login_at);

        // The code works once; the new password works from now on.
        $this->api('POST', 'rider/setup/check', ['email' => 'new@sac.test', 'code' => $code])
            ->assertUnprocessable()->assertJsonPath('reason', 'invalid_setup_code');
        $this->api('POST', 'rider/login', ['email' => 'new@sac.test', 'password' => 'my-own-pass', 'device_id' => 'phone-a'])
            ->assertOk();
        // On another phone only after signing out here, or after a reset by the club.
        $this->api('POST', 'rider/login', ['email' => 'new@sac.test', 'password' => 'my-own-pass', 'device_id' => 'phone-b'])
            ->assertStatus(409)->assertJsonPath('reason', 'signed_in_elsewhere');

        // Nothing about the code reaches the activity log.
        $logged = ActivityLog::query()->get()->map(fn($log) => json_encode($log->properties) . $log->description)->join("\n");
        $this->assertStringNotContainsString($code, $logged);
        $this->assertStringNotContainsString('setup_code_hash', $logged);
    }

    public function test_a_wrong_code_and_an_unknown_email_get_the_same_answer_and_five_wrong_tries_spend_the_code(): void
    {
        $rider = $this->rider('approved', ['email' => 'ahmed@sac.test']);
        $code = $this->makeSetupCode($rider);
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->api('POST', 'rider/setup/check', ['email' => 'nobody@sac.test', 'code' => $code], null, 'ar')
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'invalid_setup_code')
            ->assertJsonPath('errors.code.0', __('api.errors.invalid_setup_code', [], 'ar'));

        for ($i = 0; $i < Rider::SETUP_CODE_MAX_ATTEMPTS; $i++) {
            $this->api('POST', 'rider/setup/check', ['email' => 'ahmed@sac.test', 'code' => $wrong])
                ->assertUnprocessable()->assertJsonPath('reason', 'invalid_setup_code');
            $this->travel(61)->seconds(); // past the 5-a-minute sign-in limit
        }

        // Even the right code no longer works.
        $this->api('POST', 'rider/setup/password', [
            'email' => 'ahmed@sac.test', 'code' => $code, 'password' => 'my-own-pass', 'password_confirmation' => 'my-own-pass',
        ])->assertUnprocessable()->assertJsonPath('reason', 'invalid_setup_code');
        $this->assertNull($rider->refresh()->password);
    }

    public function test_an_expired_code_no_longer_works(): void
    {
        $rider = $this->rider('approved', ['email' => 'late@sac.test']);
        $code = $this->makeSetupCode($rider);

        $this->travel(Rider::SETUP_CODE_DAYS)->days();
        $this->travel(1)->minutes();

        $this->api('POST', 'rider/setup/check', ['email' => 'late@sac.test', 'code' => $code])
            ->assertUnprocessable()->assertJsonPath('reason', 'invalid_setup_code');
    }

    public function test_the_new_password_is_checked(): void
    {
        $rider = $this->rider('approved', ['email' => 'ahmed@sac.test']);
        $code = $this->makeSetupCode($rider);

        $this->api('POST', 'rider/setup/password', [
            'email' => 'ahmed@sac.test', 'code' => $code, 'password' => 'short', 'password_confirmation' => 'other',
        ])->assertUnprocessable()->assertJsonPath('reason', 'validation')->assertJsonValidationErrors('password');

        $this->assertNotNull($rider->refresh()->setup_code_hash, 'A failed form keeps the code.');
    }

    public function test_the_admin_resets_a_password_the_old_one_stops_and_every_phone_is_signed_out(): void
    {
        $rider = $this->rider('approved', ['email' => 'ahmed@sac.test', 'password' => 'old-pass-12']);
        $oldToken = $rider->createToken('mobile')->plainTextToken;

        $code = $this->makeSetupCode($rider);

        $this->assertSame(0, $rider->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/rider/profile', ['Authorization' => "Bearer {$oldToken}"])->assertUnauthorized();
        $this->api('POST', 'rider/login', ['email' => 'ahmed@sac.test', 'password' => 'old-pass-12'])
            ->assertUnprocessable()->assertJsonPath('reason', 'invalid_credentials');

        $this->api('POST', 'rider/setup/password', [
            'email' => 'ahmed@sac.test', 'code' => $code, 'password' => 'new-pass-12', 'password_confirmation' => 'new-pass-12',
        ])->assertOk();
        $this->assertTrue(ActivityLog::where('action', 'rider_password_reset')->exists());
    }

    public function test_a_rider_without_email_gets_a_code_and_sets_the_password_with_the_phone(): void
    {
        $rider = $this->rider('approved', ['phone' => '0912888777']);
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.riders.reset-password', $rider->id))
            ->assertSessionHas('setup_code');
        $code = session('setup_code');

        $this->api('POST', 'rider/setup/check', ['phone' => '0912888777', 'code' => '000000'])
            ->assertUnprocessable()->assertJsonPath('reason', 'invalid_setup_code');
        $this->api('POST', 'rider/setup/password', [
            'phone' => '+249 912 888 777', 'code' => $code, 'password' => 'new-pass-12', 'password_confirmation' => 'new-pass-12',
        ])->assertOk()->assertJsonPath('data.rider.id', $rider->id);

        // From now on: phone number + password.
        $this->api('POST', 'rider/login', ['phone' => '0912888777', 'password' => 'new-pass-12', 'device_id' => 'same-phone'])
            ->assertStatus(409)->assertJsonPath('reason', 'signed_in_elsewhere'); // the setup phone is still signed in
        $rider->tokens()->delete();
        $this->api('POST', 'rider/login', ['phone' => '0912888777', 'password' => 'new-pass-12'])->assertOk();
        $this->api('POST', 'rider/login', ['phone' => '0912888777', 'password' => 'wrong-pass'])
            ->assertUnprocessable()->assertJsonPath('reason', 'invalid_credentials');

        $viewer = new Admin();
        $viewer->forceFill(['name' => 'V', 'username' => 'viewer1', 'password' => 'x', 'role' => 'viewer', 'is_active' => true])->save();
        $this->actingAs($viewer, 'admin')->post(route('admin.riders.reset-password', $rider->id))->assertForbidden();
    }

    public function test_a_suspended_rider_learns_it_only_with_the_right_code(): void
    {
        $rider = $this->rider('approved', ['email' => 'sus@sac.test']);
        $code = $this->makeSetupCode($rider);
        $rider->forceFill(['status' => 'suspended'])->save();

        $this->api('POST', 'rider/setup/check', ['email' => 'sus@sac.test', 'code' => $code])
            ->assertForbidden()->assertJsonPath('reason', 'account_suspended');
        $this->assertSame(0, $rider->tokens()->count());
    }

    public function test_deleting_a_rider_signs_them_out_and_stops_their_pushes(): void
    {
        $rider = $this->rider('approved', ['email' => 'gone@sac.test', 'password' => 'secret-pass-1']);
        $token = $rider->createToken('mobile')->plainTextToken;
        $rider->devices()->create([
            'fcm_token' => 'fcm-token-x', 'token_hash' => \App\Models\RiderDevice::hashToken('fcm-token-x'), 'platform' => 'android',
        ]);

        $this->actingAs($this->superAdmin(), 'admin')
            ->delete(route('admin.riders.destroy', $rider->id))
            ->assertRedirect(route('admin.riders.index'));

        $this->assertSoftDeleted('tbl_riders', ['id' => $rider->id]);
        $this->assertSame(0, \Laravel\Sanctum\PersonalAccessToken::count());
        $this->assertSame(0, \App\Models\RiderDevice::count());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/rider/profile', ['Authorization' => "Bearer {$token}"])->assertUnauthorized();
        $this->api('POST', 'rider/login', ['email' => 'gone@sac.test', 'password' => 'secret-pass-1'])->assertUnprocessable();
    }
}
