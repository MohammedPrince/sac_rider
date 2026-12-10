<?php

namespace App\Support\Sms;

/** Sends a text message to a rider's phone (+249…). Implementations must not log the text or the number. */
interface SmsSender
{
    public function send(string $phone, string $message): void;
}
