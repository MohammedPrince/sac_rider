<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Rider;
use Illuminate\Http\UploadedFile;
use Tests\Feature\Api\ApiTestCase;

/** Riders from the club's member list (Baserow "Members" CSV export). */
class RiderImportTest extends ApiTestCase
{
    private const HEADER = 'id,row_id,Full Name,Member ID,Email,Phone number,Date of Birth,Status,Role,Emergency Contact,Emergency contact phone Number,Blood Type,Medical Notes,Having Passport,City,Passport Expiry Date,Is Card Printed';

    private function csv(): UploadedFile
    {
        $rows = [
            self::HEADER,
            "1,,Amr  Khalid,SDAMTCC2026102,Amr@Example.com,'+249922901221,24/04/1991,Active,عضو,Amr,'+249918989100,O-,Asthma,Yes - نعم,Omdurman - ام درمان,31/12/2031,TRUE",
            "2,,محمد عبدالرحمن,SDAMTCC2026106,sudaneseamateurcyclists@gmail.com,'+249992581852,28/02/2002,Active,عضو,x,'+249121360524,O+,\"line one\n\nline two\",No - لا,Bahry - بحري,,TRUE",
            "3,,Abroad Rider,SDAMTCC2026107,abroad@example.com,'+393519525601,19/09/1991,Active,عضو,x,'+249126000933,A+,No,Yes - نعم,Khartoum - الخرطوم,,TRUE",
            "4,,Same Person Again,SDAMTCC2026175,again@example.com,'+249922901221,10/8/2008,Active,عضو,x,'+249960044483,A+,No,Yes - نعم,Omdurman - ام درمان,,TRUE",
            "5,,Excel Damaged,SDAMTCC2026253,damaged@example.com,2.49097E+12,15/11/1986,Active,عضو,x,'+2490908073264,O+,No,Yes - نعم,Khartoum - الخرطوم,,TRUE",
            "6,,Shared Email,SDAMTCC2026169,amr@example.com,0912070725,1/1/2026,Active,عضو,x,'+249917843934,B+,No,Yes - نعم,Omdurman - ام درمان,,TRUE",
        ];

        return UploadedFile::fake()->createWithContent('members.csv', implode("\n", $rows) . "\n");
    }

    private function superAdmin(string $role = 'super_admin'): Admin
    {
        return Admin::forceCreate([
            'name' => 'Admin', 'username' => $role, 'email' => "{$role}@sac.test",
            'password' => 'admin-pass-1', 'role' => $role, 'is_active' => true,
        ]);
    }

    public function test_a_check_run_saves_nothing_and_reports_what_would_happen(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.riders.import.store'), ['file' => $this->csv(), 'check_only' => '1'])
            ->assertOk()
            ->assertSee('Check done, nothing saved: 4 new, 0 updated, 2 skipped.')
            ->assertSee('Same phone number as line 2')
            ->assertSee('damaged by Excel');

        $this->assertSame(0, Rider::count());
    }

    public function test_the_import_saves_the_app_fields_only_and_runs_again_without_duplicates(): void
    {
        $this->actingAs($this->superAdmin(), 'admin');
        $this->post(route('admin.riders.import.store'), ['file' => $this->csv(), 'check_only' => '0'])
            ->assertOk()->assertSee('Import done: 4 new riders, 0 updated, 2 skipped.');

        $amr = Rider::where('member_code', 'SDAMTCC2026102')->firstOrFail();
        $this->assertSame('Amr Khalid', $amr->full_name);
        $this->assertSame('0922901221', $amr->phone);
        $this->assertSame('amr@example.com', $amr->email);
        $this->assertSame('1991-04-24', $amr->birth_date->toDateString());
        $this->assertSame('Omdurman', $amr->city);
        $this->assertSame('approved', $amr->status);
        $this->assertNull($amr->password);

        // The club's own address is not the rider's; an address used twice stays with the first.
        $this->assertNull(Rider::where('member_code', 'SDAMTCC2026106')->value('email'));
        $shared = Rider::where('member_code', 'SDAMTCC2026169')->firstOrFail();
        $this->assertNull($shared->email);
        $this->assertNull($shared->birth_date); // born "1/1/2026": not possible
        // Members abroad keep their international number.
        $this->assertSame('+393519525601', Rider::where('member_code', 'SDAMTCC2026107')->value('phone'));

        // Medical notes never reach this database.
        $this->assertDatabaseMissing('tbl_activity_logs', ['properties' => 'Asthma']);
        foreach (Rider::all() as $rider) {
            $this->assertStringNotContainsString('Asthma', json_encode($rider->getAttributes()));
        }

        // The same file again: nobody twice; an admin's change is kept.
        $amr->forceFill(['city' => 'Khartoum'])->save();
        $this->post(route('admin.riders.import.store'), ['file' => $this->csv(), 'check_only' => '0'])
            ->assertOk()->assertSee('Import done: 0 new riders, 0 updated, 2 skipped.');
        $this->assertSame(4, Rider::count());
        $this->assertSame('Khartoum', $amr->refresh()->city);
    }

    public function test_a_rider_already_here_gets_the_member_id_and_empty_fields(): void
    {
        $existing = $this->rider('pending', ['phone' => '0922901221', 'full_name' => 'Amr (added by hand)']);

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.riders.import.store'), ['file' => $this->csv(), 'check_only' => '0'])
            ->assertOk()->assertSee('3 new riders, 1 updated');

        $existing->refresh();
        $this->assertSame('SDAMTCC2026102', $existing->member_code);
        $this->assertSame('Amr (added by hand)', $existing->full_name);
        $this->assertSame('pending', $existing->status);
        $this->assertSame('amr@example.com', $existing->email);
    }

    public function test_only_a_super_admin_can_import(): void
    {
        $this->actingAs($this->superAdmin('coach'), 'admin')
            ->get(route('admin.riders.import'))->assertForbidden();
        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.riders.import'))->assertOk()->assertSee('Member list (CSV)');
    }

    public function test_the_admin_can_save_a_phone_number_from_abroad(): void
    {
        $rider = $this->rider();

        $this->actingAs($this->superAdmin(), 'admin')
            ->put(route('admin.riders.update', $rider->id), [
                'full_name' => 'Abroad', 'phone' => '+966 56 385 7120', 'bike_type' => 'road', 'language' => 'ar',
            ])->assertSessionHas('success');

        $this->assertSame('+966563857120', $rider->refresh()->phone);
    }
}
