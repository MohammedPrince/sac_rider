<?php

namespace Tests\Feature\Api;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;

class AuthApiTest extends ApiTestCase
{
    public function test_a_registered_rider_signs_in_with_a_code(): void
    {
        $rider = $this->rider('pending');

        $this->api('POST', 'rider/otp/request', ['phone' => $rider->phone])
            ->assertOk()
            ->assertExactJson(['data' => ['expires_in' => 300, 'resend_in' => 60]]);

        $code = $this->sms->lastCode();
        $this->assertNotNull($code);
        $this->assertNotSame($code, OtpCode::first()->code_hash, 'The code is stored hashed.');

        $response = $this->api('POST', 'rider/otp/verify', ['phone' => $rider->phone, 'code' => $code])
            ->assertOk()
            ->assertJsonPath('data.rider', [
                'id' => $rider->id, 'full_name' => $rider->full_name, 'phone' => $rider->phone, 'status' => 'pending',
            ]);

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertNotNull($response->json('data.expires_at'));
        $this->assertTrue($rider->tokens()->first()->expires_at->isAfter(now()->addDays(364)), 'Code sign-in tokens last a year too.');
        $this->assertSame(0, OtpCode::count(), 'The code is deleted after use.');
        $this->assertNotNull($rider->refresh()->last_login_at);

        // The token works.
        $this->getJson('/api/v1/rider/profile', ['Authorization' => 'Bearer ' . $response->json('data.token')])
            ->assertOk()->assertJsonPath('data.id', $rider->id);
    }

    public function test_a_rider_signs_in_with_email_and_password_for_one_year(): void
    {
        $this->freezeSecond();
        $rider = $this->rider('approved', ['email' => 'ahmed@sac.test', 'password' => 'secret-pass-1']);

        // Email is matched whatever the case.
        $response = $this->api('POST', 'rider/login', ['email' => ' Ahmed@SAC.test ', 'password' => 'secret-pass-1'])
            ->assertOk()
            ->assertJsonPath('data.rider.id', $rider->id)
            ->assertJsonPath('data.rider.status', 'approved')
            ->assertJsonPath('data.expires_at', now()->addDays(365)->utc()->format('Y-m-d\TH:i:s\Z'));

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertTrue($rider->tokens()->first()->expires_at->equalTo(now()->addDays(365)));
        $this->assertNotNull($rider->refresh()->last_login_at);

        $this->getJson('/api/v1/rider/profile', ['Authorization' => "Bearer {$token}"])->assertOk();

        // A year and a day later the token no longer works: the app signs in again.
        $this->travel(366)->days();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/rider/profile', ['Authorization' => "Bearer {$token}"])
            ->assertUnauthorized()->assertJsonPath('reason', 'unauthenticated');
    }

    public function test_a_wrong_password_and_an_unknown_email_get_the_same_answer(): void
    {
        $this->rider('approved', ['email' => 'ahmed@sac.test', 'password' => 'secret-pass-1']);
        $this->rider('approved', ['email' => 'nopass@sac.test']); // no password set yet

        foreach ([
            ['ahmed@sac.test', 'wrong-pass'],
            ['nobody@sac.test', 'secret-pass-1'],
            ['nopass@sac.test', 'anything-1'],
        ] as [$email, $password]) {
            $this->api('POST', 'rider/login', ['email' => $email, 'password' => $password], null, 'ar')
                ->assertUnprocessable()
                ->assertJsonPath('reason', 'invalid_credentials')
                ->assertJsonPath('errors.email.0', __('api.errors.invalid_credentials', [], 'ar'));
        }
        $this->assertSame(0, \Laravel\Sanctum\PersonalAccessToken::count());
    }

    public function test_email_and_password_are_required(): void
    {
        $this->api('POST', 'rider/login', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'validation')
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_blocked_riders_learn_their_status_only_with_the_right_password(): void
    {
        $rider = $this->rider('suspended', ['email' => 'sus@sac.test', 'password' => 'secret-pass-1']);

        $this->api('POST', 'rider/login', ['email' => 'sus@sac.test', 'password' => 'wrong-pass'])
            ->assertUnprocessable()->assertJsonPath('reason', 'invalid_credentials');
        $this->api('POST', 'rider/login', ['email' => 'sus@sac.test', 'password' => 'secret-pass-1'])
            ->assertForbidden()->assertJsonPath('reason', 'account_suspended');
        $this->assertSame(0, $rider->tokens()->count());
    }

    public function test_password_guessing_is_rate_limited(): void
    {
        $this->rider('approved', ['email' => 'ahmed@sac.test', 'password' => 'secret-pass-1']);

        for ($i = 0; $i < 5; $i++) {
            $this->api('POST', 'rider/login', ['email' => 'ahmed@sac.test', 'password' => "wrong-{$i}-x"])->assertUnprocessable();
        }
        $this->api('POST', 'rider/login', ['email' => 'AHMED@sac.test', 'password' => 'secret-pass-1'])
            ->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_the_admin_sets_the_app_password_and_old_phones_are_signed_out(): void
    {
        $admin = \App\Models\Admin::forceCreate([
            'name' => 'Coach', 'username' => 'coach', 'email' => 'coach@sac.test',
            'password' => 'admin-pass-1', 'role' => 'super_admin', 'is_active' => true,
        ]);
        $rider = $this->rider('approved', ['email' => 'old@sac.test', 'password' => 'old-pass-1']);
        $rider->createToken('mobile');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.riders.update', $rider->id), [
                'full_name' => $rider->full_name, 'phone' => $rider->phone, 'email' => 'New@SAC.test',
                'password' => 'new-pass-12', 'password_confirmation' => 'new-pass-12',
                'bike_type' => 'road', 'language' => 'ar',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.riders.show', $rider->id));

        $rider->refresh();
        $this->assertSame('new@sac.test', $rider->email);
        $this->assertSame(0, $rider->tokens()->count(), 'A new password signs out every phone.');

        $this->api('POST', 'rider/login', ['email' => 'new@sac.test', 'password' => 'new-pass-12'])->assertOk();

        // Saving the form with the password left blank keeps it.
        $this->actingAs($admin, 'admin')->put(route('admin.riders.update', $rider->id), [
            'full_name' => $rider->full_name, 'phone' => $rider->phone, 'email' => 'new@sac.test',
            'bike_type' => 'road', 'language' => 'ar',
        ])->assertSessionHasNoErrors();
        $this->api('POST', 'rider/login', ['email' => 'new@sac.test', 'password' => 'new-pass-12'])->assertOk();
        $this->assertSame(2, $rider->tokens()->count());
    }

    public function test_an_unknown_phone_is_told_to_fill_in_the_join_form(): void
    {
        $this->api('POST', 'rider/otp/request', ['phone' => '+249911111111'], null, 'ar')
            ->assertNotFound()
            ->assertJsonPath('reason', 'not_registered')
            ->assertJsonPath('message', __('api.errors.not_registered', [], 'ar'));

        $this->assertSame([], $this->sms->sent);
    }

    public function test_rejected_and_suspended_riders_cannot_sign_in(): void
    {
        foreach (['rejected', 'suspended'] as $status) {
            $rider = $this->rider($status);
            $this->api('POST', 'rider/otp/request', ['phone' => $rider->phone])
                ->assertForbidden()
                ->assertJsonPath('reason', 'account_' . $status)
                ->assertJsonPath('message', __('api.errors.account_' . $status, [], 'en'));
        }
    }

    public function test_the_phone_must_be_in_plus_249_form(): void
    {
        foreach (['0912345678', '+249812345678', '+24991234567', '00249912345678'] as $phone) {
            $this->api('POST', 'rider/otp/request', ['phone' => $phone])
                ->assertUnprocessable()
                ->assertJsonPath('reason', 'validation')
                ->assertJsonValidationErrors('phone');
        }
    }

    public function test_a_wrong_code_is_rejected_and_the_fifth_wrong_try_spends_it(): void
    {
        $rider = $this->rider();
        $this->api('POST', 'rider/otp/request', ['phone' => $rider->phone]);
        $right = $this->sms->lastCode();
        $wrong = $right === '000000' ? '111111' : '000000';

        for ($i = 1; $i <= 4; $i++) {
            $this->api('POST', 'rider/otp/verify', ['phone' => $rider->phone, 'code' => $wrong])
                ->assertUnprocessable()->assertJsonPath('reason', 'incorrect_code');
        }
        $this->api('POST', 'rider/otp/verify', ['phone' => $rider->phone, 'code' => $wrong])
            ->assertUnprocessable()->assertJsonPath('reason', 'expired');

        // Even the right code no longer works.
        $this->api('POST', 'rider/otp/verify', ['phone' => $rider->phone, 'code' => $right])
            ->assertUnprocessable()->assertJsonPath('reason', 'expired');
    }

    public function test_an_old_code_has_expired(): void
    {
        $rider = $this->rider();
        OtpCode::create(['phone' => $rider->phone, 'code_hash' => Hash::make('123456'), 'expires_at' => now()->subSecond()]);

        $this->api('POST', 'rider/otp/verify', ['phone' => $rider->phone, 'code' => '123456'])
            ->assertUnprocessable()->assertJsonPath('reason', 'expired');
    }

    public function test_codes_are_rate_limited_per_phone(): void
    {
        $rider = $this->rider();

        $this->api('POST', 'rider/otp/request', ['phone' => $rider->phone])->assertOk();
        $this->api('POST', 'rider/otp/request', ['phone' => $rider->phone])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('reason', 'too_many_requests');
    }

    public function test_logout_revokes_the_token(): void
    {
        $rider = $this->rider();
        $token = $rider->createToken('mobile')->plainTextToken;
        $headers = ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'];

        $this->postJson('/api/v1/rider/logout', [], $headers)->assertOk()->assertExactJson(['data' => null]);
        $this->assertSame(0, $rider->tokens()->count());
    }

    public function test_rider_routes_need_a_token(): void
    {
        $this->getJson('/api/v1/rider/main-data')->assertUnauthorized()->assertJsonPath('reason', 'unauthenticated');
        // Without Accept: application/json too (no redirect to a login page).
        $this->get('/api/v1/rider/main-data')->assertUnauthorized();
    }

    public function test_a_rider_suspended_after_signing_in_is_stopped(): void
    {
        $rider = $this->rider();
        $token = $rider->createToken('mobile')->plainTextToken;
        $rider->forceFill(['status' => 'suspended'])->save();

        $this->getJson('/api/v1/rider/main-data', ['Authorization' => "Bearer {$token}"])
            ->assertForbidden()->assertJsonPath('reason', 'account_suspended');
    }
}
