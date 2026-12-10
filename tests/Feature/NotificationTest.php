<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Notification;
use App\Models\Rider;
use App\Models\RiderDevice;
use App\Support\Push\FcmPushSender;
use App\Support\Push\PushSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Api\ApiTestCase;

class NotificationTest extends ApiTestCase
{
    private FakePush $push;
    private Admin $coach;

    protected function setUp(): void
    {
        parent::setUp();

        $this->push = new FakePush();
        $this->app->instance(PushSender::class, $this->push);

        $this->coach = Admin::forceCreate([
            'name' => 'Coach Sara', 'username' => 'sara', 'email' => 'sara@sac.test',
            'password' => 'admin-pass-1', 'role' => 'coach', 'is_active' => true,
        ]);
    }

    private function device(Rider $rider, string $lang = 'ar', ?string $token = null): string
    {
        $token ??= 'fcm-token-' . $rider->id . '-' . str_repeat('x', 30);
        $this->api('POST', 'rider/devices', ['token' => $token, 'platform' => 'android', 'lang' => $lang], $rider)->assertOk();

        return $token;
    }

    private function sendForm(array $data)
    {
        return $this->actingAs($this->coach, 'admin')->post(route('admin.notifications.store'), $data + [
            'title_en' => 'Saturday ride at 6', 'title_ar' => 'جولة السبت 6', 'body_en' => 'Meet at Tuti bridge.', 'body_ar' => 'التجمع عند كبري توتي.',
            'type' => 'general',
        ]);
    }

    public function test_a_coach_sends_to_a_group_and_riders_get_the_inbox_and_a_push_in_their_language(): void
    {
        $amna = $this->rider('approved', ['language' => 'en']);
        $omar = $this->rider('approved');
        $outside = $this->rider('approved');
        $suspended = $this->rider('suspended');
        $group = $this->group($amna, $omar, $suspended);

        $amnaToken = $this->device($amna, 'en');
        $this->device($omar, 'ar');
        $this->device($outside);

        $this->sendForm(['audience_type' => 'groups', 'group_ids' => [$group->id]])->assertRedirect()->assertSessionHas('success');

        $n = Notification::firstOrFail();
        $this->assertSame(2, $n->recipients_count, 'Suspended riders get nothing.');
        $this->assertSame('sent', $n->status);
        $this->assertSame([2, 2, 0], [$n->devices_count, $n->push_sent, $n->push_failed]);
        $this->assertSame($this->coach->id, $n->created_by);

        // One push per language, with the notification id in the data.
        $this->assertCount(2, $this->push->sent);
        $en = collect($this->push->sent)->firstWhere('title', 'Saturday ride at 6');
        $this->assertSame([$amnaToken], array_values($en['tokens']));
        $this->assertSame((string) $n->id, $en['data']['notification_id']);
        $this->assertNotNull(collect($this->push->sent)->firstWhere('title', 'جولة السبت 6'));

        // The inbox in the app.
        $this->api('GET', 'rider/notifications', [], $amna)
            ->assertOk()
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonPath('data.has_more', false)
            ->assertJsonPath('data.items.0.id', $n->id)
            ->assertJsonPath('data.items.0.title_ar', 'جولة السبت 6')
            ->assertJsonPath('data.items.0.read_at', null);
        $this->api('GET', 'rider/notifications', [], $outside)->assertJsonPath('data.items', [])->assertJsonPath('data.unread_count', 0);
        $this->api('GET', 'rider/main-data', [], $omar)->assertJsonPath('data.unread_notifications', 1);

        // Reading it.
        $this->api('POST', "rider/notifications/{$n->id}/read", [], $amna)->assertOk()->assertJsonPath('data.unread_count', 0);
        $this->api('GET', "rider/notifications/{$n->id}", [], $amna)->assertOk()->assertJsonPath('data.read_at', fn($v) => is_string($v));
        $this->api('POST', "rider/notifications/{$n->id}/read", [], $outside)->assertNotFound();

        $this->actingAs($this->coach, 'admin')->get(route('admin.notifications.show', $n->id) . '?lang=en')
            ->assertOk()->assertSee($amna->full_name)->assertSee(__('admin.notifications.unread', [], 'en'));
    }

    public function test_audiences_all_approved_and_chosen_riders(): void
    {
        $approved = $this->rider('approved', ['full_name' => 'No Phone Yet']);
        $pending = $this->rider('pending', ['full_name' => 'Has The App']);
        $this->rider('rejected');
        $this->device($pending);

        // Picking by name: only riders whose phone receives push are listed and accepted.
        $this->actingAs($this->coach, 'admin')->get(route('admin.notifications.create'))
            ->assertOk()->assertSee('Has The App')->assertDontSee('No Phone Yet');
        $this->sendForm(['audience_type' => 'riders', 'rider_ids' => [$approved->id]])
            ->assertSessionHas('error', __('admin.notifications.no_recipients'));

        $this->sendForm(['audience_type' => 'approved']);
        $this->sendForm(['audience_type' => 'all']);
        $this->sendForm(['audience_type' => 'riders', 'rider_ids' => [$pending->id, $approved->id]]);

        $this->assertSame([1, 2, 1], Notification::orderBy('id')->pluck('recipients_count')->all());
        $this->api('GET', 'rider/notifications/unread-count', [], $pending)->assertJsonPath('data.unread_count', 2);
        $this->api('POST', 'rider/notifications/read-all', [], $pending)->assertJsonPath('data.unread_count', 0);
        $this->api('GET', 'rider/notifications/unread-count', [], $approved)->assertJsonPath('data.unread_count', 2);

        // Nobody to send to; a group is required for "groups".
        $this->sendForm(['audience_type' => 'groups'])->assertSessionHasErrors('group_ids');
        $empty = $this->group();
        $this->sendForm(['audience_type' => 'groups', 'group_ids' => [$empty->id]])->assertSessionHas('error', __('admin.notifications.no_recipients'));
        $this->sendForm(['audience_type' => 'all', 'link_url' => 'javascript:alert(1)'])->assertSessionHasErrors('link_url');
    }

    public function test_dead_tokens_are_switched_off_and_tokens_are_stored_encrypted(): void
    {
        $rider = $this->rider('approved');
        $token = $this->device($rider);
        $this->push->invalid = [$token];

        $this->sendForm(['audience_type' => 'approved']);

        $this->assertFalse(RiderDevice::firstOrFail()->is_active);
        $this->assertSame(1, Notification::firstOrFail()->push_failed);

        $raw = DB::table('tbl_rider_devices')->first();
        $this->assertStringNotContainsString($token, json_encode($raw), 'The token is encrypted at rest.');
        $this->assertSame(hash('sha256', $token), $raw->token_hash);
        $this->assertArrayNotHasKey('fcm_token', RiderDevice::first()->toArray());
    }

    public function test_a_phone_moves_to_the_rider_who_signs_in_and_sign_out_removes_it(): void
    {
        $first = $this->rider('approved');
        $second = $this->rider('approved');
        $token = $this->device($first);
        $this->device($second, 'en', $token);

        $this->assertSame(1, RiderDevice::count());
        $this->assertSame($second->id, RiderDevice::first()->rider_id);

        $this->api('POST', 'rider/logout', ['device_token' => $token], $second)->assertOk();
        $this->assertSame(0, RiderDevice::count());

        $this->api('POST', 'rider/devices', ['token' => 'short', 'platform' => 'android'], $first)->assertStatus(422);
        $this->api('POST', 'rider/devices', ['token' => str_repeat('a', 40), 'platform' => 'windows'], $first)->assertStatus(422);
        $this->api('GET', 'rider/notifications')->assertStatus(401);
    }

    public function test_publishing_an_announcement_can_notify_its_audience(): void
    {
        $member = $this->rider('approved');
        $other = $this->rider('approved');
        $group = $this->group($member);
        $this->device($member);

        $this->actingAs($this->coach, 'admin')->post(route('admin.announcements.store'), [
            'title_en' => 'Group ride', 'title_ar' => 'جولة جماعية', 'body_ar' => '<b>تجمع</b>   عند الكبري',
            'group_id' => $group->id, 'is_published' => 1, 'send_push' => 1,
        ])->assertRedirect(route('admin.announcements.index'));

        $n = Notification::firstOrFail();
        $this->assertSame(['announcement', 1], [$n->type, $n->recipients_count]);
        $this->assertSame('تجمع عند الكبري', $n->body_ar);
        $this->assertNotNull($n->announcement_id);
        $this->api('GET', 'rider/notifications', [], $other)->assertJsonPath('data.items', []);
        $this->api('GET', 'rider/notifications', [], $member)->assertJsonPath('data.items.0.announcement_id', $n->announcement_id);

        // A draft is saved but not pushed; the button pushes a published one again.
        $this->actingAs($this->coach, 'admin')->post(route('admin.announcements.store'), [
            'title_en' => 'Draft', 'title_ar' => 'مسودة', 'is_published' => 0, 'send_push' => 1,
        ]);
        $this->assertSame(1, Notification::count());

        $this->actingAs($this->coach, 'admin')->post(route('admin.announcements.push', $n->announcement_id))->assertSessionHas('success');
        $this->assertSame(2, Notification::count());

        $this->actingAs($this->coach, 'admin')->get(route('admin.notifications.index') . '?lang=ar')->assertOk()->assertSee('جولة جماعية');
    }

    public function test_a_deleted_notification_leaves_every_inbox_and_viewers_cannot_send(): void
    {
        $rider = $this->rider('approved');
        $this->sendForm(['audience_type' => 'approved']);
        $n = Notification::firstOrFail();

        $this->actingAs($this->coach, 'admin')->delete(route('admin.notifications.destroy', $n->id))->assertSessionHas('success');
        $this->api('GET', 'rider/notifications', [], $rider)->assertJsonPath('data.items', [])->assertJsonPath('data.unread_count', 0);

        $viewer = Admin::forceCreate([
            'name' => 'V', 'username' => 'v', 'email' => 'v@sac.test', 'password' => 'admin-pass-1', 'role' => 'viewer', 'is_active' => true,
        ]);
        $this->actingAs($viewer, 'admin')->get(route('admin.notifications.index'))->assertOk();
        $this->actingAs($viewer, 'admin')->get(route('admin.notifications.create'))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.notifications.store'), [])->assertForbidden();
    }

    public function test_the_fcm_sender_signs_in_with_the_service_account_and_reads_fcm_errors(): void
    {
        // Windows PHP needs its bundled openssl.cnf to make a key.
        $options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        $cnf = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';
        if (!getenv('OPENSSL_CONF') && is_file($cnf)) {
            $options['config'] = $cnf;
        }
        $key = openssl_pkey_new($options);
        if (!$key) {
            $this->markTestSkipped('OpenSSL cannot create a test key here.');
        }
        openssl_pkey_export($key, $pem, null, $options);
        $path = storage_path('framework/testing-firebase.json');
        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, json_encode([
            'project_id' => 'sac-test', 'client_email' => 'push@sac-test.iam.gserviceaccount.com',
            'private_key' => $pem, 'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3599]),
            'fcm.googleapis.com/*' => function ($request) {
                return match ($request['message']['token']) {
                    'good' => Http::response(['name' => 'projects/sac-test/messages/1']),
                    'gone' => Http::response(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404),
                    default => Http::response(['error' => ['status' => 'UNAVAILABLE']], 503),
                };
            },
        ]);

        try {
            $result = (new FcmPushSender($path))->send([7 => 'good', 8 => 'gone', 9 => 'busy'], 'Hello', 'Body', ['notification_id' => '5']);
        } finally {
            @unlink($path);
        }

        $this->assertSame([7 => 'sent', 8 => 'invalid', 9 => 'failed'], $result);
        Http::assertSent(fn($r) => str_contains($r->url(), '/v1/projects/sac-test/messages:send')
            && $r->hasHeader('Authorization', 'Bearer ya29.test')
            && $r['message']['data'] === ['notification_id' => '5']
            && $r['message']['notification'] === ['title' => 'Hello', 'body' => 'Body']);
        Http::assertSent(function ($r) {
            if (!str_contains($r->url(), 'oauth2')) {
                return false;
            }
            [, $claims] = explode('.', $r['assertion']);
            $claims = json_decode(base64_decode(strtr($claims, '-_', '+/')), true);

            return $claims['iss'] === 'push@sac-test.iam.gserviceaccount.com'
                && $claims['scope'] === 'https://www.googleapis.com/auth/firebase.messaging';
        });
    }
}

/** Records pushes instead of sending them. */
class FakePush implements PushSender
{
    public array $sent = [];
    public array $invalid = [];

    public function send(array $tokens, string $title, ?string $body, array $data = []): array
    {
        $this->sent[] = compact('tokens', 'title', 'body', 'data');

        return array_map(fn($t) => in_array($t, $this->invalid, true) ? self::INVALID : self::SENT, $tokens);
    }
}
