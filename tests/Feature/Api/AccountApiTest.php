<?php

namespace Tests\Feature\Api;

use App\Models\Rider;
use Illuminate\Support\Facades\Hash;

/** The rider changes their password and deletes their account in the app. */
class AccountApiTest extends ApiTestCase
{
    private function tokenFor(Rider $rider, string $name = 'mobile:this'): string
    {
        return $rider->createToken($name)->plainTextToken;
    }

    private function sendAs(string $method, string $uri, array $data, string $token)
    {
        $this->app['auth']->forgetGuards();

        return $this->json($method, '/api/v1/' . $uri, $data, ['Accept' => 'application/json', 'Authorization' => "Bearer {$token}"]);
    }

    public function test_the_rider_changes_the_password_and_other_phones_are_signed_out(): void
    {
        $rider = $this->rider('approved', ['email' => 'rider@sac.test', 'password' => 'old-pass-1']);
        $token = $this->tokenFor($rider);
        $this->tokenFor($rider, 'mobile:other');

        $this->sendAs('POST', 'rider/password', ['current_password' => 'wrong-pass', 'password' => 'new-pass-1', 'password_confirmation' => 'new-pass-1'], $token)
            ->assertStatus(422)->assertJsonPath('reason', 'wrong_password');

        $this->sendAs('POST', 'rider/password', ['current_password' => 'old-pass-1', 'password' => 'new-pass-1', 'password_confirmation' => 'new-pass-1'], $token)
            ->assertOk()->assertExactJson(['data' => null]);

        $this->assertTrue(Hash::check('new-pass-1', $rider->refresh()->password));
        $this->assertSame(['mobile:this'], $rider->tokens()->pluck('name')->all());
        // This phone stays signed in.
        $this->sendAs('GET', 'rider/profile', [], $token)->assertOk();
    }

    public function test_a_rider_without_a_password_sets_one_without_the_current_one(): void
    {
        $rider = $this->rider('approved', ['email' => 'sms@sac.test']);

        $this->sendAs('POST', 'rider/password', ['password' => 'new-pass-1', 'password_confirmation' => 'new-pass-1'], $this->tokenFor($rider))
            ->assertOk();
        $this->assertTrue(Hash::check('new-pass-1', $rider->refresh()->password));
    }

    public function test_the_new_password_must_be_confirmed(): void
    {
        $rider = $this->rider('approved', ['password' => 'old-pass-1']);

        $this->sendAs('POST', 'rider/password', ['current_password' => 'old-pass-1', 'password' => 'new-pass-1', 'password_confirmation' => 'other'], $this->tokenFor($rider))
            ->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_the_rider_deletes_the_account_and_it_is_soft_deleted(): void
    {
        $rider = $this->rider('approved', ['email' => 'gone@sac.test', 'password' => 'my-pass-12']);
        $token = $this->tokenFor($rider);
        $rider->devices()->create(['token_hash' => \App\Models\RiderDevice::hashToken('fcm-token'), 'fcm_token' => 'fcm-token', 'platform' => 'android', 'lang' => 'ar', 'is_active' => true]);

        $this->sendAs('DELETE', 'rider/account', ['current_password' => 'nope'], $token)
            ->assertStatus(422)->assertJsonPath('reason', 'wrong_password');
        $this->assertNotSoftDeleted($rider);

        $this->sendAs('DELETE', 'rider/account', ['current_password' => 'my-pass-12'], $token)
            ->assertOk()->assertExactJson(['data' => null]);

        $this->assertSoftDeleted($rider);
        $this->assertSame(0, $rider->tokens()->count());
        $this->assertSame(0, $rider->devices()->count());
        $this->assertDatabaseHas('tbl_activity_logs', ['action' => 'rider_deleted_account']);

        // Signed out, and the email no longer signs in.
        $this->sendAs('GET', 'rider/profile', [], $token)->assertStatus(401);
        $this->api('POST', 'rider/login', ['email' => 'gone@sac.test', 'password' => 'my-pass-12'])
            ->assertStatus(422)->assertJsonPath('reason', 'invalid_credentials');
    }
}
