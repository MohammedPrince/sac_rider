<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131 Mobile Safari/537.36';

    public function test_the_landing_page_opens_in_english_and_arabic(): void
    {
        $this->withHeader('User-Agent', self::BROWSER)->get('/?lang=en')
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee(__('site.hero.title', [], 'en'))
            ->assertSee(__('site.footer.visitors_today', [], 'en'))
            ->assertSee(config('site.join_form_url'), false)
            ->assertSee('assets/site/images/logo.jpg', false);

        $this->withHeader('User-Agent', self::BROWSER)->get('/?lang=ar')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee(__('site.hero.title', [], 'ar'));
    }

    public function test_a_visitor_is_counted_once_a_day_and_every_visit_adds_up(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '41.95.1.10'])->withHeader('User-Agent', self::BROWSER)->get('/');
        $this->withServerVariables(['REMOTE_ADDR' => '41.95.1.10'])->withHeader('User-Agent', self::BROWSER)->get('/');
        $this->withServerVariables(['REMOTE_ADDR' => '41.95.1.11'])->withHeader('User-Agent', self::BROWSER)->get('/');

        $this->assertSame(2, DB::table('tbl_site_visits')->count(), 'Two visitors today.');
        $this->assertSame(3, (int) DB::table('tbl_site_visits')->sum('hits'), 'Three visits.');

        // No IP address or browser string is stored, only a hash.
        $row = DB::table('tbl_site_visits')->first();
        $this->assertSame(64, strlen($row->visitor_hash));
        $this->assertStringNotContainsString('41.95', json_encode(DB::table('tbl_site_visits')->get()));

        // The next page shows the numbers (cached for a minute, refreshed after each visit).
        $this->withHeader('User-Agent', self::BROWSER)->get('/?lang=en')
            ->assertSeeInOrder([__('site.footer.visitors_today', [], 'en')])
            ->assertSee('<strong dir="ltr">2</strong>', false);

        // A new day: the same person is a new visitor.
        $this->travel(1)->days();
        $this->withServerVariables(['REMOTE_ADDR' => '41.95.1.10'])->withHeader('User-Agent', self::BROWSER)->get('/');
        $this->assertSame(3, DB::table('tbl_site_visits')->count());
    }

    public function test_bots_and_signed_in_admins_are_not_counted(): void
    {
        $this->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')->get('/')->assertOk();
        $this->withHeader('User-Agent', '')->get('/')->assertOk();

        $admin = Admin::forceCreate([
            'name' => 'Coach', 'username' => 'coach', 'email' => 'coach@sac.test',
            'password' => 'admin-pass-1', 'role' => 'super_admin', 'is_active' => true,
        ]);
        $this->actingAs($admin, 'admin')->withHeader('User-Agent', self::BROWSER)->get('/')->assertOk();

        $this->assertSame(0, DB::table('tbl_site_visits')->count());
    }

    public function test_the_dashboard_shows_the_visitors(): void
    {
        $this->withHeader('User-Agent', self::BROWSER)->get('/');

        $admin = Admin::forceCreate([
            'name' => 'Coach', 'username' => 'coach', 'email' => 'coach@sac.test',
            'password' => 'admin-pass-1', 'role' => 'viewer', 'is_active' => true,
        ]);
        $this->actingAs($admin, 'admin')->get(route('admin.dashboard') . '?lang=en')
            ->assertOk()
            ->assertSee(__('admin.dashboard.visitors_title', [], 'en'))
            ->assertSee(__('admin.dashboard.total_visitors', ['count' => 1], 'en'));
    }
}
