<?php

namespace App\Repositories\Api;

use App\Exceptions\ApiException;
use App\Models\OtpCode;
use App\Models\Rider;
use App\Support\ActivityLogger;
use App\Support\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

/**
 * Rider sign-in with email + password or a one-time code. Never log the phone, the email, the password,
 * the code or the token.
 */
class AuthRepository
{
    public function __construct(protected SmsSender $sms)
    {
    }

    public function requestCode(string $phone): array
    {
        $this->signInAllowed($phone);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        try {
            $otp = DB::transaction(function () use ($phone, $code) {
                OtpCode::where('phone', $phone)->delete();

                return OtpCode::create([
                    'phone' => $phone,
                    'code_hash' => Hash::make($code),
                    'expires_at' => now()->addSeconds(OtpCode::TTL_SECONDS),
                ]);
            });

            $this->sms->send($phone, __('api.sms.code', ['code' => $code, 'minutes' => intdiv(OtpCode::TTL_SECONDS, 60)]));
        } catch (Throwable $e) {
            report($e);
            if (isset($otp)) {
                $otp->delete();
            }

            return ['success' => false];
        }

        return [
            'success' => true,
            'data' => ['expires_in' => OtpCode::TTL_SECONDS, 'resend_in' => OtpCode::RESEND_SECONDS],
        ];
    }

    public function verifyCode(string $phone, string $code): array
    {
        $otp = OtpCode::where('phone', $phone)->latest('id')->first();

        if (!$otp || $otp->isSpent()) {
            $otp?->delete();
            throw ApiException::make(422, 'expired', ['code' => [__('api.errors.expired')]]);
        }

        if (!Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            if ($otp->attempts >= OtpCode::MAX_ATTEMPTS) {
                $otp->delete();
                throw ApiException::make(422, 'expired', ['code' => [__('api.errors.expired')]]);
            }
            throw ApiException::make(422, 'incorrect_code', ['code' => [__('api.errors.incorrect_code')]]);
        }

        // The account may have changed since the code was sent.
        $rider = $this->signInAllowed($phone);

        return $this->issueToken($rider, 'code', fn() => OtpCode::where('phone', $phone)->delete());
    }

    /**
     * Email + password, as set by the club in the admin panel. A wrong email and a wrong password get the
     * same answer, so the API does not tell who is a member. Never log the email or the password.
     */
    public function login(string $email, string $password): array
    {
        $email = mb_strtolower(trim($email));
        $rider = Rider::where('email', $email)->first();

        if (!$rider || !$rider->password) {
            Hash::check($password, self::dummyHash()); // same time as a real check
            throw $this->invalidCredentials();
        }
        if (!Hash::check($password, $rider->password)) {
            throw $this->invalidCredentials();
        }
        // Only after the right password: the account's status is not shown to guessers.
        if ($rider->isBlocked()) {
            throw ApiException::make(403, 'account_' . $rider->status);
        }

        return $this->issueToken($rider, 'password', function () use ($rider, $password) {
            if (Hash::needsRehash($rider->password)) {
                $rider->password = $password; // "hashed" cast
            }
        });
    }

    /**
     * First sign-in (or after a reset by the club), step 1: checks email + the setup code from the admin panel
     * without using it up, so the app can then ask for the new password.
     */
    public function checkSetupCode(string $email, string $code): void
    {
        $this->riderForSetupCode($email, $code);
    }

    /**
     * Step 2: the same email + code with the new password. Sets it, spends the code, signs out any other phone
     * and signs this one in.
     */
    public function setPassword(string $email, string $code, string $password): array
    {
        $rider = $this->riderForSetupCode($email, $code);

        return $this->issueToken($rider, 'setup_code', function () use ($rider, $password) {
            $rider->tokens()->delete();
            $rider->forceFill([
                'password' => $password, // "hashed" cast
                'setup_code_hash' => null,
                'setup_code_expires_at' => null,
                'setup_code_attempts' => 0,
            ]);
        });
    }

    /**
     * 422 invalid_setup_code for an unknown email, a wrong, expired or spent code alike: the API never says who is
     * a member. The fifth wrong try spends the code. Blocked riders learn their status only with the right code.
     */
    private function riderForSetupCode(string $email, string $code): Rider
    {
        $rider = Rider::where('email', mb_strtolower(trim($email)))->first();

        if (!$rider || !$rider->hasSetupCode()) {
            Hash::check($code, self::dummyHash()); // same time as a real check
            throw $this->invalidSetupCode();
        }
        if (!Hash::check($code, $rider->setup_code_hash)) {
            // Query-builder increment: no model event, so nothing about the code reaches the activity log.
            Rider::whereKey($rider->id)->increment('setup_code_attempts');
            throw $this->invalidSetupCode();
        }
        if ($rider->isBlocked()) {
            throw ApiException::make(403, 'account_' . $rider->status);
        }

        return $rider;
    }

    private function invalidSetupCode(): ApiException
    {
        return ApiException::make(422, 'invalid_setup_code', ['code' => [__('api.errors.invalid_setup_code')]]);
    }

    /**
     * A Sanctum token valid for services.rider_api.token_days (1 year): the app keeps it and stays signed in.
     *
     * @return array{success: bool, token?: string, expires_at?: \Illuminate\Support\Carbon, rider?: Rider}
     */
    private function issueToken(Rider $rider, string $method, ?callable $before = null): array
    {
        $expiresAt = now()->addDays(max(1, (int) config('services.rider_api.token_days', 365)));

        try {
            $token = DB::transaction(function () use ($rider, $before, $expiresAt) {
                if ($before) {
                    $before();
                }
                $rider->forceFill(['last_login_at' => now()])->save();

                return $rider->createToken('mobile', ['*'], $expiresAt)->plainTextToken;
            });
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }

        ActivityLogger::log(
            'login',
            'Rider signed in to the app',
            $rider,
            ['method' => $method],
            ['type' => 'rider', 'id' => $rider->id, 'name' => $rider->full_name],
            'auth',
        );

        return ['success' => true, 'token' => $token, 'expires_at' => $expiresAt, 'rider' => $rider];
    }

    private function invalidCredentials(): ApiException
    {
        return ApiException::make(422, 'invalid_credentials', ['email' => [__('api.errors.invalid_credentials')]]);
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make('sac-no-such-rider');
    }

    /** Ends this phone's session; with its FCM token, the phone also stops receiving the rider's pushes. */
    public function logout(Rider $rider, ?string $deviceToken = null): void
    {
        $rider->currentAccessToken()?->delete();
        if ($deviceToken) {
            $rider->devices()->where('token_hash', \App\Models\RiderDevice::hashToken($deviceToken))->delete();
        }
    }

    /** 404 not_registered, or 403 for rejected / suspended accounts. */
    private function signInAllowed(string $phone): Rider
    {
        $rider = Rider::where('phone', $phone)->first();

        if (!$rider) {
            throw ApiException::make(404, 'not_registered');
        }
        if ($rider->isBlocked()) {
            throw ApiException::make(403, 'account_' . $rider->status);
        }

        return $rider;
    }
}
