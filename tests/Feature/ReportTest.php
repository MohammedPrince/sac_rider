<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Ride;
use App\Models\Rider;
use App\Repositories\Admin\ReportRepository;
use Tests\Feature\Api\ApiTestCase;

class ReportTest extends ApiTestCase
{
    private Admin $viewer;
    private Rider $strong;
    private Rider $gpsOnly;
    private Rider $idle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 18:00:00');

        $this->viewer = Admin::forceCreate([
            'name' => 'Viewer', 'username' => 'viewer', 'email' => 'viewer@sac.test',
            'password' => 'admin-pass-1', 'role' => 'viewer', 'is_active' => true,
        ]);

        $this->strong = $this->rider('approved', ['full_name' => 'Amna Power', 'ftp_watts' => 200, 'weight_kg' => 60]);
        $this->gpsOnly = $this->rider('approved', ['full_name' => 'Bashir Phone']);
        $this->idle = $this->rider('approved', ['full_name' => 'Hassan Idle']);
        $this->rider('pending', ['full_name' => 'Pending Person']);

        // Amna has a plan: week 1 day 1 = Monday 7 Dec. She rides it a day late (still counts).
        $workout = $this->workout();
        $this->assign($this->plan('members', [], $workout), ['rider_id' => $this->strong->id, 'start_date' => '2026-12-07']);

        $this->ride($this->strong, '2026-12-08 06:00', [
            'workout_id' => $workout->id, 'power_source' => 'power_meter', 'avg_power' => 180, 'best_20min_power' => 240,
            'avg_hr' => 150, 'max_hr' => 182, 'zone_seconds' => [600, 1800, 600, 300, 0, 0],
        ]);
        $this->ride($this->strong, '2026-11-20 06:00', ['power_source' => 'power_meter', 'avg_power' => 170, 'best_20min_power' => 220]);
        // Bashir rides with a phone only: power is a GPS estimate.
        $this->ride($this->gpsOnly, '2026-12-09 06:00', ['power_source' => 'gps_estimate', 'avg_power' => 150, 'best_20min_power' => 300]);
    }

    private function ride(Rider $rider, string $at, array $attrs = []): Ride
    {
        $ride = new Ride();
        $ride->forceFill($attrs + [
            'rider_id' => $rider->id,
            'started_at' => $at,
            'distance_m' => 30000,
            'moving_seconds' => 3600,
            'elapsed_seconds' => 3800,
            'avg_speed_kmh' => 30,
        ])->save();

        return $ride;
    }

    public function test_the_club_report_adds_up_and_flags_estimates(): void
    {
        $repo = app(ReportRepository::class);
        [$from, $to] = $repo->period(null, null);
        $report = $repo->clubReport($from, $to, null);

        $this->assertSame(3, $report['totals']['riders'], 'Approved riders only.');
        $this->assertSame(2, $report['totals']['active_riders']);
        $this->assertSame(3, $report['totals']['rides']);
        $this->assertEquals(90.0, $report['totals']['distance_km']);

        $amna = $report['rows']->firstWhere('rider.id', $this->strong->id);
        $this->assertSame(240, $amna['best_20']);
        $this->assertFalse($amna['best_20_estimated']);
        $this->assertSame(228, $amna['est_ftp']);
        $this->assertSame(['direction' => 'up', 'ftp' => 228, 'pct' => 14], $amna['ftp_suggestion']);
        $this->assertSame([1, 1, 100], [$amna['plan_planned'], $amna['plan_done'], $amna['plan_pct']]);
        $this->assertSame(175, $amna['avg_power']);

        $bashir = $report['rows']->firstWhere('rider.id', $this->gpsOnly->id);
        $this->assertTrue($bashir['avg_power_estimated']);
        $this->assertTrue($bashir['best_20_estimated']);
        $this->assertNull($bashir['ftp_suggestion'], 'GPS estimates never change the FTP.');

        $this->assertSame([$this->idle->id], $report['inactive']->pluck('rider.id')->all());
        $this->assertSame(1800, $report['zones'][1]['seconds']);
        $this->assertEquals(54.5, $report['zones'][1]['pct']);
    }

    public function test_every_admin_can_open_the_reports_in_both_languages(): void
    {
        $this->actingAs($this->viewer, 'admin')->get(route('admin.reports.index') . '?lang=en&sort=best_20')
            ->assertOk()
            ->assertSee(__('admin.reports.title', [], 'en'))
            ->assertSeeInOrder(['Bashir Phone', 'Amna Power', 'Hassan Idle'])
            ->assertDontSee('Pending Person')
            ->assertSee(__('admin.reports.ftp_up', [], 'en'))
            ->assertSee('class="est-tag"', false);

        $this->actingAs($this->viewer, 'admin')->get(route('admin.reports.index') . '?lang=ar')
            ->assertOk()
            ->assertSee(__('admin.reports.title', [], 'ar'));

        $this->actingAs($this->viewer, 'admin')->get(route('admin.reports.rider', $this->strong->id) . '?lang=en')
            ->assertOk()
            ->assertSee(__('admin.reports.ftp_advice_up', ['ftp' => 228, 'pct' => 14, 'current' => 200], 'en'))
            ->assertSee(__('admin.reports.done', [], 'en'))
            ->assertSee(__('admin.reports.best_longest', [], 'en'));

        $this->actingAs($this->viewer, 'admin')->get(route('admin.reports.rider', $this->gpsOnly->id) . '?lang=ar')
            ->assertOk()
            ->assertSee(__('admin.reports.ftp_from_estimate', [], 'ar'));

        $this->actingAs($this->viewer, 'admin')->get(route('admin.reports.rider', $this->idle->id))->assertOk();
    }

    public function test_the_group_filter_and_csv_export(): void
    {
        $group = $this->group($this->gpsOnly);

        $this->actingAs($this->viewer, 'admin')->get(route('admin.reports.index', ['group_id' => $group->id, 'lang' => 'en']))
            ->assertOk()
            ->assertSee('Bashir Phone')
            ->assertDontSee('Amna Power');

        $csv = $this->actingAs($this->viewer, 'admin')->get(route('admin.reports.export', ['from' => '2026-11-01', 'to' => '2026-12-10']))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=sac-riders-20261101-20261210.csv')
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBFRider,", $csv);
        $this->assertStringContainsString('"Amna Power"', $csv);
        $this->assertStringNotContainsString('+249', $csv, 'No phone numbers in the export.');
    }

    public function test_weeks_start_on_monday_in_arabic_too(): void
    {
        // Carbon takes the first day of the week from the locale (Saturday for Arabic); plans use Monday.
        app()->setLocale('ar');
        $repo = app(ReportRepository::class);
        [$from, $to] = $repo->period('2026-11-01', '2026-12-10');
        $report = $repo->riderReport($this->strong->id, $from, $to);

        $this->assertSame('2026-12-07', $report['plan']['sessions'][0]['date']->toDateString());
        $this->assertSame('done', $report['plan']['sessions'][0]['status']);
        $this->assertSame('2026-10-26', $report['weeks'][0]['week']->toDateString(), 'Monday of the week of 1 Nov.');
        $this->assertTrue(collect($report['weeks'])->every(fn($w) => $w['week']->isMonday()));
    }

    public function test_the_period_is_clamped(): void
    {
        $repo = app(ReportRepository::class);

        [$from, $to] = $repo->period('2020-01-01', '2030-01-01');
        $this->assertSame('2026-12-10', $to->toDateString(), 'Never in the future.');
        $this->assertSame('2025-12-10', $from->toDateString(), 'At most a year.');

        [$from, $to] = $repo->period('2026-12-09', '2026-12-01');
        $this->assertSame($to->toDateString(), $from->toDateString());

        $this->actingAs($this->viewer, 'admin')->get(route('admin.reports.index', ['from' => 'nonsense']))->assertSessionHasErrors('from');
    }

    public function test_guests_cannot_see_reports(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect();
        $this->get(route('admin.reports.export'))->assertRedirect();
    }
}
