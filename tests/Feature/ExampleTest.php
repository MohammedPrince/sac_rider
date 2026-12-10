<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_opens_the_landing_page_without_the_admin_address(): void
    {
        // No database in this test: the visitor counter shows zeros and the page still opens.
        // The public must not learn where the admin panel is.
        $this->get('/')->assertOk()
            ->assertDontSee('/admin', false)
            ->assertSee('https://www.facebook.com/sudanese.amateure.cyclist/', false);
    }

    public function test_admin_pages_need_a_signed_in_admin(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
    }

    public function test_login_page_loads_in_both_languages(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Admin sign in');
        $this->get('/admin/login?lang=ar')->assertOk()->assertSee('دخول الإدارة');
    }
}
