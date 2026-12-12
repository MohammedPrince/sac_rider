<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Api\ApiTestCase;

/** Editing a rider and changing their app password from the admin panel. */
class RiderAdminTest extends ApiTestCase
{
    private function coach(string $role = 'coach'): Admin
    {
        return Admin::forceCreate([
            'name' => 'Coach', 'username' => $role, 'email' => "{$role}@sac.test",
            'password' => 'admin-pass-1', 'role' => $role, 'is_active' => true,
        ]);
    }

    public function test_a_coach_edits_a_rider_and_the_phone_is_saved_in_local_form(): void
    {
        $rider = $this->rider('approved', ['email' => 'old@sac.test']);

        $this->actingAs($this->coach(), 'admin')
            ->put(route('admin.riders.update', $rider->id), [
                'full_name' => 'New Name', 'phone' => '+249 911 222 333', 'email' => 'NEW@sac.test',
                'bike_type' => 'mtb', 'language' => 'ar', 'city' => 'Omdurman', 'weight_kg' => 70,
            ])
            ->assertRedirect(route('admin.riders.show', $rider->id))
            ->assertSessionHas('success');

        $rider->refresh();
        $this->assertSame('New Name', $rider->full_name);
        $this->assertSame('0911222333', $rider->phone);
        $this->assertSame('new@sac.test', $rider->email);
        $this->assertSame('mtb', $rider->bike_type);

        $this->get(route('admin.riders.show', $rider->id))->assertOk()->assertSee('0911222333');
    }

    public function test_a_wrong_phone_is_refused(): void
    {
        $rider = $this->rider();

        $this->actingAs($this->coach(), 'admin')
            ->put(route('admin.riders.update', $rider->id), [
                'full_name' => 'X', 'phone' => '012000010', 'bike_type' => 'road', 'language' => 'en',
            ])
            ->assertSessionHasErrors('phone');
    }

    public function test_a_coach_changes_the_app_password_and_the_rider_signs_in_with_it(): void
    {
        $rider = $this->rider('approved', ['email' => 'pw@sac.test', 'password' => 'old-pass-12']);
        $rider->createToken('phone');

        $this->actingAs($this->coach(), 'admin')
            ->post(route('admin.riders.password', $rider->id), ['password' => 'new-pass-34', 'password_confirmation' => 'new-pass-34'])
            ->assertRedirect()
            ->assertSessionHas('success', __('admin.riders.password_changed'));

        $rider->refresh();
        $this->assertTrue(Hash::check('new-pass-34', $rider->password));
        $this->assertNull($rider->setup_code_hash);
        $this->assertSame(0, $rider->tokens()->count(), 'Signed out on every phone.');
        $this->assertDatabaseHas('tbl_activity_logs', ['action' => 'rider_password_changed']);

        $this->app['auth']->forgetGuards();
        $this->api('POST', 'rider/login', ['email' => 'pw@sac.test', 'password' => 'new-pass-34'])->assertOk();
    }

    public function test_the_password_must_be_confirmed_and_a_viewer_cannot_change_it(): void
    {
        $rider = $this->rider('approved', ['email' => 'pw@sac.test']);

        $this->actingAs($this->coach(), 'admin')
            ->post(route('admin.riders.password', $rider->id), ['password' => 'new-pass-34', 'password_confirmation' => 'other-pass'])
            ->assertSessionHasErrors('password');

        $this->actingAs($this->coach('viewer'), 'admin')
            ->post(route('admin.riders.password', $rider->id), ['password' => 'new-pass-34', 'password_confirmation' => 'new-pass-34'])
            ->assertForbidden();

        $this->assertNull($rider->fresh()->password);
    }

    public function test_the_rider_list_has_suspend_and_delete_buttons(): void
    {
        $rider = $this->rider('approved');

        $this->actingAs($this->coach('super_admin'), 'admin')
            ->get(route('admin.riders.index'))
            ->assertOk()
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('value="suspend"', false);

        // A coach may suspend but not delete.
        $this->actingAs($this->coach(), 'admin')
            ->get(route('admin.riders.index'))
            ->assertSee('value="suspend"', false)
            ->assertDontSee('name="_method" value="DELETE"', false);

        $this->post(route('admin.riders.status', $rider->id), ['action' => 'suspend'])->assertSessionHas('success');
        $this->assertSame('suspended', $rider->refresh()->status);
    }

    public function test_a_super_admin_deletes_the_selected_riders(): void
    {
        $a = $this->rider();
        $b = $this->rider();
        $keep = $this->rider();
        $a->createToken('mobile');

        $this->actingAs($this->coach('super_admin'), 'admin')
            ->get(route('admin.riders.index'))
            ->assertSee('data-bulk-all', false)
            ->assertSee('name="ids[]" value="' . $a->id . '"', false);

        $this->from(route('admin.riders.index'))
            ->delete(route('admin.riders.destroy-many'), ['ids' => [$a->id, $b->id, 999999]])
            ->assertRedirect(route('admin.riders.index'))
            ->assertSessionHas('success', '2 riders deleted.');

        $this->assertSoftDeleted($a);
        $this->assertSoftDeleted($b);
        $this->assertNotSoftDeleted($keep);
        $this->assertSame(0, $a->tokens()->count());

        $this->delete(route('admin.riders.destroy-many'), ['ids' => []])->assertSessionHasErrors('ids');
    }

    public function test_a_coach_cannot_delete_selected_riders(): void
    {
        $rider = $this->rider();

        $this->actingAs($this->coach(), 'admin')
            ->get(route('admin.riders.index'))
            ->assertDontSee('data-bulk-all', false);
        $this->delete(route('admin.riders.destroy-many'), ['ids' => [$rider->id]])->assertForbidden();
        $this->assertNotSoftDeleted($rider);
    }
}
