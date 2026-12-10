<?php

namespace App\Support\Sms;

use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Development stand-in for an SMS provider: writes the message to storage/logs/sms.log
 * so you can sign in on the emulator. It refuses to run outside local and testing,
 * because the message holds a sign-in code.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new RuntimeException('SMS_DRIVER=log is for local development only. Configure a real SMS provider.');
        }

        Log::channel('sms')->info("To {$phone}: {$message}");
    }
}
