<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Models\RiderDevice;
use App\Support\Push\PushSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pushes a notification to the phones of its recipients (the inbox rows already exist).
 * One message per phone, in the phone's language. Dead tokens are switched off.
 * Runs once: a retry would push the same message twice to the phones that already got it.
 */
class SendNotificationPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 600;

    public function __construct(public int $notificationId)
    {
    }

    public function handle(PushSender $push): void
    {
        $notification = Notification::find($this->notificationId);
        if (!$notification) {
            return;     // deleted before it went out
        }
        $notification->update(['status' => 'sending']);

        $data = array_filter([
            'notification_id' => (string) $notification->id,
            'type' => $notification->type,
            'announcement_id' => $notification->announcement_id ? (string) $notification->announcement_id : null,
            'link_url' => $notification->link_url,
        ]);

        $devices = RiderDevice::query()
            ->where('is_active', true)
            ->whereIn('rider_id', $notification->recipients()->select('rider_id'))
            ->whereHas('rider', fn($q) => $q->whereNotIn('status', ['rejected', 'suspended']))
            ->get(['id', 'fcm_token', 'lang']);

        $sent = $failed = 0;
        $dead = [];
        foreach ($devices->groupBy(fn($d) => $d->lang === 'en' ? 'en' : 'ar') as $lang => $group) {
            $title = $lang === 'en' ? $notification->title_en : $notification->title_ar;
            $body = $lang === 'en' ? $notification->body_en : $notification->body_ar;
            $body = $body ? Str::limit(trim(strip_tags($body)), 240) : null;

            foreach ($group->chunk(500) as $chunk) {
                $tokens = $chunk->pluck('fcm_token', 'id')->all();
                foreach ($push->send($tokens, $title, $body, $data + ['lang' => $lang]) as $deviceId => $status) {
                    match ($status) {
                        PushSender::SENT => $sent++,
                        PushSender::INVALID => $dead[] = $deviceId,
                        default => $failed++,
                    };
                }
            }
        }

        if ($dead) {
            RiderDevice::whereIn('id', $dead)->update(['is_active' => false]);
        }

        $notification->update([
            'status' => 'sent',
            'sent_at' => now(),
            'devices_count' => $devices->count(),
            'push_sent' => $sent,
            'push_failed' => $failed + count($dead),
        ]);
    }

    public function failed(?Throwable $e): void
    {
        Notification::whereKey($this->notificationId)->update(['status' => 'failed']);
    }
}
