<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Rider;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Api\ApiTestCase;

class AddRiderTest extends ApiTestCase
{
    private Admin $coach;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();

        $this->coach = Admin::forceCreate([
            'name' => 'Coach Sara', 'username' => 'sara', 'email' => 'sara@sac.test',
            'password' => 'admin-pass-1', 'role' => 'coach', 'is_active' => true,
        ]);
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Ahmed Ali',
            'phone' => '+249912345678',
            'email' => 'Ahmed@Example.com',
            'birth_date' => '1995-04-20',
            'city' => 'omdurman',
            'gender' => 'male',
            'language' => 'ar',
            'status' => 'approved',
            'bike_type' => 'road',
            'skill_level' => 'intermediate',
            'emergency_name' => 'Ali Ahmed',
            'emergency_phone' => '+249911111111',
            'blood_type' => 'O+',
            'medical_notes' => 'None',
            'address' => 'Omdurman, Block 5',
            'has_passport' => 'yes',
            'passport_expiry' => '2030-01-31',
            'photo' => UploadedFile::fake()->image('me.jpg', 300, 300),
            'terms' => '1',
        ], $overrides);
    }

    private function fakeBaserow(int $submitStatus = 200): void
    {
        Http::fake([
            'api.baserow.io/*/upload-file/' => Http::response(['name' => 'abc_member-photo.jpg']),
            'api.baserow.io/*/submit/' => Http::response(
                $submitStatus === 200 ? ['row_id' => 7] : ['error' => 'ERROR_REQUEST_BODY_VALIDATION', 'detail' => ['field_8976052' => []]],
                $submitStatus,
            ),
        ]);
    }

    public function test_a_coach_adds_a_rider_who_is_saved_here_and_sent_to_the_registration_form(): void
    {
        $this->fakeBaserow();

        $response = $this->actingAs($this->coach, 'admin')->post(route('admin.riders.store'), $this->form());

        $rider = Rider::where('phone', '+249912345678')->firstOrFail();
        $response->assertRedirect(route('admin.riders.show', $rider->id))->assertSessionHas('success');

        // Our database: contact + app details, approved, with a setup code for the first sign-in.
        $this->assertSame('ahmed@example.com', $rider->email);
        $this->assertSame('Omdurman', $rider->city);
        $this->assertSame('approved', $rider->status);
        $this->assertSame($this->coach->id, $rider->approved_by);
        $code = session('setup_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue(Hash::check($code, $rider->setup_code_hash));
        // Registration-only answers are not columns of tbl_riders.
        $this->assertArrayNotHasKey('medical_notes', $rider->getAttributes());

        // Baserow: the photo first, then the answers by field id, selects as option ids.
        Http::assertSentCount(2);
        Http::assertSent(fn(Request $r) => str_ends_with($r->url(), '/upload-file/') && $r->isMultipart());
        Http::assertSent(function (Request $r) {
            if (!str_ends_with($r->url(), '/submit/')) {
                return false;
            }
            $d = $r->data();

            return $d['field_8976038'] === 'Ahmed Ali'
                && $d['field_8976040'] === 'ahmed@example.com'
                && $d['field_8976041'] === '+249912345678'
                && $d['field_8976042'] === '1995-04-20'
                && $d['field_8976044'] === 6477414            // Intermediate
                && $d['field_8976048'] === 6477446            // O+
                && $d['field_8976051'] === 6477455            // Omdurman
                && $d['field_8976050'] === 6477448            // Has passport: yes
                && $d['field_8976055'] === '2030-01-31'
                && $d['field_8976056'] === [['name' => 'abc_member-photo.jpg']]
                && $d['field_8991963'] === 6484141            // Terms, Arabic option
                && $d['field_8976049'] === 'None';
        });
    }

    public function test_if_the_registration_form_refuses_the_rider_is_not_added(): void
    {
        $this->fakeBaserow(400);

        $this->actingAs($this->coach, 'admin')
            ->from(route('admin.riders.create'))
            ->post(route('admin.riders.store'), $this->form(['has_passport' => 'no', 'passport_expiry' => null]))
            ->assertRedirect(route('admin.riders.create'))
            ->assertSessionHas('error', __('admin.riders.registration_failed'))
            ->assertSessionHasInput('full_name', 'Ahmed Ali');

        $this->assertDatabaseMissing('tbl_riders', ['phone' => '+249912345678']);
    }

    public function test_validation_and_roles(): void
    {
        $this->actingAs($this->coach, 'admin')->get(route('admin.riders.create') . '?lang=ar')
            ->assertOk()->assertSee('فصيلة الدم');

        // Bad phone, passport without expiry, no photo, terms not ticked: nothing goes to Baserow.
        $this->actingAs($this->coach, 'admin')
            ->post(route('admin.riders.store'), $this->form([
                'phone' => '0912345678', 'passport_expiry' => null, 'photo' => null, 'terms' => null,
            ]))
            ->assertSessionHasErrors(['phone', 'passport_expiry', 'photo', 'terms']);
        Http::assertNothingSent();

        $viewer = Admin::forceCreate([
            'name' => 'Viewer', 'username' => 'viewer', 'email' => 'viewer@sac.test',
            'password' => 'admin-pass-1', 'role' => 'viewer', 'is_active' => true,
        ]);
        $this->actingAs($viewer, 'admin')->get(route('admin.riders.create'))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.riders.store'), $this->form())->assertForbidden();
        $this->assertSame(0, Rider::count());
    }
}
