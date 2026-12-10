<?php

namespace App\Support\Push;

use Illuminate\Support\Facades\Log;

/**
 * Development stand-in for FCM: writes what would be sent to storage/logs/push.log
 * (how many phones and the title, never the tokens). Inbox rows are still created, so the app shows them.
 */
class LogPushSender implements PushSender
{
    public function send(array $tokens, string $title, ?string $body, array $data = []): array
    {
        Log::channel('push')->info('Push to ' . count($tokens) . ' device(s): ' . $title, [
            'notification_id' => $data['notification_id'] ?? null,
        ]);

        return array_map(fn() => self::SENT, $tokens);
    }
}
