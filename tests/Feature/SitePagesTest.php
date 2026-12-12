<?php

namespace Tests\Feature;

use App\Support\AppSwitch;
use Tests\Feature\Api\ApiTestCase;

/** Privacy policy, terms and the rider guide; default rider messages are not stored. */
class SitePagesTest extends ApiTestCase
{
    public function test_the_public_pages_open_in_both_languages(): void
    {
        foreach (['privacy' => ['Privacy policy', 'سياسة الخصوصية'], 'terms' => ['Terms of use', 'شروط الاستخدام'], 'guide' => ['the rider guide', 'دليل الدراج']] as $page => [$en, $ar]) {
            $this->get("/{$page}?lang=en")->assertOk()->assertSee($en)->assertSee('mailto:' . config('site.contact_email'), false);
            $this->get("/{$page}?lang=ar")->assertOk()->assertSee($ar)->assertSee('dir="rtl"', false);
        }
        $this->get('/guide?lang=ar')->assertSee('sac-rider-guide-ar.pdf');
        $this->get('/?lang=en')->assertSee(route('privacy', ['lang' => 'en']), false);
    }

    public function test_the_default_pause_message_saved_unchanged_stays_the_default(): void
    {
        AppSwitch::set(false, __('api.errors.app_disabled', [], 'en'), 'رسالة النادي');

        $this->assertNull(AppSwitch::settings()['message_en']);
        $this->assertSame('رسالة النادي', AppSwitch::settings()['message_ar']);
    }
}
