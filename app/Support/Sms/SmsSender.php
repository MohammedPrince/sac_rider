<?php

namespace App\Support\Sms;

/**
 * Sends a text message to a rider's phone, given in the local form (0912…). A provider that needs +249…
 * uses App\Support\Phone::international(). Implementations must not log the text or the number.
 */
interface SmsSender
{
    public function send(string $phone, string $message): void;
}
