<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Support\AppSwitch;
use Tests\Feature\Api\ApiTestCase;

class AppSwitchTest extends ApiTestCase
{
    private function superAdmin(): Admin
    {
        return Admin::forceCreate([
            'name' => 'Boss', 'username' => 'boss', 'email' => 'boss@sac.test',
            'password' => 'admin-pass-1', 'role' => 'super_admin', 'is_active' => true,
        ]);
    }

    public function test_the_app_is_on_by_default(): void
    {
        $rider = $this->rider();

        $this->api('GET', 'app/status', [], $rider)
            ->assertOk()->assertExactJson(['data' => ['enabled' => true, 'scope' => null, 'message' => null, 'update' => ['android' => null, 'ios' => null]]]);
        $this->api('GET', 'rider/main-data', [], $rider)->assertOk();
    }

    public function test_a_super_admin_turns_the_app_off_for_everyone_with_a_message(): void
    {
        $boss = $this->superAdmin();
        $rider = $this->rider();
        $rider->forceFill(['email' => 'r@sac.test', 'password' => 'rider-pass-1'])->save();

        $this->actingAs($boss, 'admin')
            ->put(route('admin.app-control.update'), ['enabled' => '0', 'message_en' => 'Back on Friday.', 'message_ar' => 'نعود يوم الجمعة.'])
            ->assertSessionHas('success', __('admin.app_control.saved_off'));
        $this->assertFalse(AppSwitch::isOn());

        // Every API route answers 503 app_disabled with the club's message in the rider's language; sign-in too.
        $this->api('GET', 'rider/main-data', [], $rider, 'ar')
            ->assertStatus(503)->assertJson(['reason' => 'app_disabled', 'message' => 'نعود يوم الجمعة.']);
        $this->api('GET', 'plans')->assertStatus(503)->assertJson(['message' => 'Back on Friday.']);
        $this->api('POST', 'rider/login', ['email' => 'r@sac.test', 'password' => 'rider-pass-1'])
            ->assertStatus(503)->assertJsonPath('reason', 'app_disabled');

        // Status still answers, so the app can show the message and see when it is back.
        $this->api('GET', 'app/status')->assertOk()
            ->assertExactJson(['data' => ['enabled' => false, 'scope' => 'all', 'message' => 'Back on Friday.', 'update' => ['android' => null, 'ios' => null]]]);

        // The panel shows a banner on every page.
        $this->actingAs($boss, 'admin')->get(route('admin.dashboard') . '?lang=en')->assertSee(__('admin.app_control.banner', [], 'en'));

        // On again, empty messages: back to normal; the rider's token still works.
        $this->actingAs($boss, 'admin')->put(route('admin.app-control.update'), ['enabled' => '1', 'message_en' => '', 'message_ar' => ''])->assertSessionHas('success');
        $this->api('GET', 'rider/main-data', [], $rider)->assertOk();
        $this->assertDatabaseHas('tbl_activity_logs', ['action' => 'app_turned_off']);
        $this->assertDatabaseHas('tbl_activity_logs', ['action' => 'app_turned_on']);

        // Off without a message: the default text.
        AppSwitch::set(false, null, null);
        $this->api('GET', 'plans')->assertStatus(503)->assertJson(['message' => __('api.errors.app_disabled', [], 'en')]);
    }

    public function test_a_coach_turns_the_app_off_for_one_rider_only(): void
    {
        $coach = Admin::forceCreate([
            'name' => 'Coach', 'username' => 'coach', 'email' => 'coach@sac.test',
            'password' => 'admin-pass-1', 'role' => 'coach', 'is_active' => true,
        ]);
        $off = $this->rider();
        $off->forceFill(['email' => 'off@sac.test', 'password' => 'rider-pass-1'])->save();
        $other = $this->rider();

        $this->actingAs($coach, 'admin')->post(route('admin.riders.app-access', $off->id), ['enabled' => '0'])
            ->assertSessionHas('success', __('admin.riders.app_turned_off'));
        $this->assertFalse($off->refresh()->app_enabled);

        $this->api('GET', 'rider/main-data', [], $off)->assertForbidden()->assertJsonPath('reason', 'app_disabled_rider');
        $this->api('POST', 'rider/login', ['email' => 'off@sac.test', 'password' => 'rider-pass-1'])
            ->assertForbidden()->assertJsonPath('reason', 'app_disabled_rider');
        $this->api('GET', 'app/status', [], $off)->assertOk()->assertJsonPath('data.scope', 'rider');
        $this->api('GET', 'rider/main-data', [], $other)->assertOk();

        // Listed on the App control page; coaches cannot open that page.
        $this->actingAs($coach, 'admin')->get(route('admin.app-control.edit'))->assertForbidden();
        $this->actingAs($this->superAdmin(), 'admin')->get(route('admin.app-control.edit'))->assertOk()->assertSee($off->full_name);

        $this->actingAs($coach, 'admin')->post(route('admin.riders.app-access', $off->id), ['enabled' => '1']);
        $this->api('GET', 'rider/main-data', [], $off)->assertOk();
    }

    public function test_status_tells_a_suspended_rider_until_the_club_reactivates_them(): void
    {
        $rider = $this->rider('suspended');

        $this->api('GET', 'rider/main-data', [], $rider, 'ar')->assertForbidden()
            ->assertJsonPath('reason', 'account_suspended')
            ->assertJsonPath('message', __('api.errors.account_suspended', [], 'ar'));
        $this->api('GET', 'app/status', [], $rider, 'ar')->assertOk()->assertExactJson(['data' => [
            'enabled' => false, 'scope' => 'suspended', 'message' => __('api.errors.account_suspended', [], 'ar'), 'update' => ['android' => null, 'ios' => null],
        ]]);

        $rider->forceFill(['status' => 'approved'])->save();
        $this->api('GET', 'app/status', [], $rider)->assertOk()->assertJsonPath('data.enabled', true);
    }
}
