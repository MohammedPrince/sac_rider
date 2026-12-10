<?php

namespace App\Support\Push;

/**
 * Sends a push notification to phones. Picked by PUSH_DRIVER (config services.push.driver).
 * Implementations must never log the device tokens.
 */
interface PushSender
{
    public const SENT = 'sent';
    public const INVALID = 'invalid';   // the token is dead (app removed, token rotated): deactivate it
    public const FAILED = 'failed';     // try again later

    /**
     * @param string[] $tokens FCM registration tokens
     * @param array<string, string> $data string values only (FCM rule)
     * @return array<int, string> one status per token, same keys as $tokens
     */
    public function send(array $tokens, string $title, ?string $body, array $data = []): array;
}
