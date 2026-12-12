<?php

namespace App\Repositories\Api;

use App\Exceptions\ApiException;
use App\Models\OtpCode;
use App\Models\Rider;
use App\Support\AppSwitch;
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

    public function verifyCode(string $phone, string $code, ?string $deviceId = null): array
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
        $this->onlyThisPhone($rider, $deviceId);

        return $this->issueToken($rider, 'code', $deviceId, fn() => OtpCode::where('phone', $phone)->delete());
    }

    /**
     * Phone number (or, for older app versions, email) + password. A wrong number and a wrong password get the
     * same answer, so the API does not tell who is a member. Never log the phone, the email or the password.
     */
    public function login(?string $phone, ?string $email, string $password, ?string $deviceId = null): array
    {
        $rider = $phone !== null
            ? Rider::where('phone', $phone)->first()
            : Rider::where('email', mb_strtolower(trim((string) $email)))->first();

        if (!$rider || !$rider->password) {
            Hash::check($password, self::dummyHash()); // same time as a real check
            throw $this->invalidCredentials();
        }
        if (!Hash::check($password, $rider->password)) {
            throw $this->invalidCredentials();
        }
        // Only after the right password: the account's status is not shown to guessers.
        AppSwitch::ensureRiderAllowed($rider);
        $this->onlyThisPhone($rider, $deviceId);

        return $this->issueToken($rider, 'password', $deviceId, function () use ($rider, $password) {
            if (Hash::needsRehash($rider->password)) {
                $rider->password = $password; // "hashed" cast
            }
        });
    }

    /**
     * First sign-in (or after a reset by the club), step 1: checks email + the setup code from the admin panel
     * without using it up, so the app can then ask for the new password.
     */
    public function checkSetupCode(?string $email, ?string $code, ?string $phone = null): void
    {
        $this->riderForSetup($email, $code, $phone);
    }

    /**
     * Step 2: the same email + code with the new password. Sets it, spends the code, signs out any other phone
     * and signs this one in. The setup code comes from the club, so this is also how a rider moves to a new
     * phone (old phone lost or changed): the club presses "Reset password".
     */
    public function setPassword(?string $email, ?string $code, string $password, ?string $deviceId = null, ?string $phone = null): array
    {
        $rider = $this->riderForSetup($email, $code, $phone);

        return $this->issueToken($rider, $code === null ? 'setup_phone' : 'setup_code', $deviceId, function () use ($rider, $password) {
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
    private function riderForSetupCode(?Rider $rider, string $code): Rider
    {
        if (!$rider || !$rider->hasSetupCode()) {
            Hash::check($code, self::dummyHash()); // same time as a real check
            throw $this->invalidSetupCode();
        }
        if (!Hash::check($code, $rider->setup_code_hash)) {
            // Query-builder increment: no model event, so nothing about the code reaches the activity log.
            Rider::whereKey($rider->id)->increment('setup_code_attempts');
            throw $this->invalidSetupCode();
        }
        AppSwitch::ensureRiderAllowed($rider);

        return $rider;
    }

    /**
     * Who the rider is, from two of: the phone number on file, the email on file, a setup code from the club.
     * Phone + email (first time, no password yet), phone + code (riders without an email, or after a reset), and
     * email + code (older app versions).
     */
    private function riderForSetup(?string $email, ?string $code, ?string $phone): Rider
    {
        $byEmail = fn() => $email !== null ? Rider::where('email', mb_strtolower(trim($email)))->first() : null;

        if ($code !== null) {
            return $this->riderForSetupCode($phone !== null ? Rider::where('phone', $phone)->first() : $byEmail(), $code);
        }
        if ($phone !== null && $email !== null) {
            return $this->riderForPhone($email, $phone);
        }

        throw $this->invalidSetupPhone();
    }

    /**
     * First sign-in without a code: email + the phone number the club has on file. Only while the account has
     * no password (new rider, or after "Reset password" by the club), so a set password can never be replaced
     * this way. Unknown email, wrong number and "password already set" get the same 422 invalid_setup_phone.
     * Five wrong numbers lock it until the club resets the password.
     */
    private function riderForPhone(string $email, string $phone): Rider
    {
        $rider = Rider::where('email', mb_strtolower(trim($email)))->first();

        if (!$rider || $rider->password || $rider->setup_code_attempts >= Rider::SETUP_CODE_MAX_ATTEMPTS) {
            throw $this->invalidSetupPhone();
        }
        if (!hash_equals((string) $rider->phone, $phone)) {
            // Query-builder increment: no model event, so nothing reaches the activity log.
            Rider::whereKey($rider->id)->increment('setup_code_attempts');
            throw $this->invalidSetupPhone();
        }
        AppSwitch::ensureRiderAllowed($rider);

        return $rider;
    }

    private function invalidSetupPhone(): ApiException
    {
        return ApiException::make(422, 'invalid_setup_phone', ['phone' => [__('api.errors.invalid_setup_phone')]]);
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
    private function issueToken(Rider $rider, string $method, ?string $deviceId, ?callable $before = null): array
    {
        $expiresAt = now()->addDays(max(1, (int) config('services.rider_api.token_days', 365)));
        $name = self::tokenName($deviceId);

        try {
            $token = DB::transaction(function () use ($rider, $before, $expiresAt, $name) {
                if ($before) {
                    $before();
                }
                // Signing in again on the same phone (reinstalled app, lost token) replaces its old session.
                if ($name !== self::UNKNOWN_PHONE) {
                    $rider->tokens()->where('name', $name)->delete();
                }
                $rider->forceFill(['last_login_at' => now()])->save();

                return $rider->createToken($name, ['*'], $expiresAt)->plainTextToken;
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

    /** Token name for a session from a phone the app did not identify (older app versions). */
    private const UNKNOWN_PHONE = 'mobile';

    /**
     * One phone per rider. The app sends its Android ID as device_id; the token is named after a hash of it,
     * so the raw ID is never stored. Sessions that have expired do not count.
     */
    private static function tokenName(?string $deviceId): string
    {
        $deviceId = trim((string) $deviceId);

        return $deviceId === '' ? self::UNKNOWN_PHONE : 'mobile:' . substr(hash('sha256', $deviceId), 0, 40);
    }

    /**
     * 409 signed_in_elsewhere when the rider is signed in on another phone. Only checked after the right
     * password or code, so it tells nothing to guessers. The rider signs out on the old phone, or the club
     * presses "Reset password" (lost phone), which signs out every phone.
     */
    private function onlyThisPhone(Rider $rider, ?string $deviceId): void
    {
        $name = self::tokenName($deviceId);
        $elsewhere = $rider->tokens()
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->when($name !== self::UNKNOWN_PHONE, fn($q) => $q->where('name', '!=', $name))
            ->exists();

        if ($elsewhere) {
            throw ApiException::make(409, 'signed_in_elsewhere');
        }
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

    /**
     * The signed-in rider changes their password in the app. Riders who signed in with an SMS code and never set
     * one may set one without current_password. Keeps this phone signed in and signs out every other phone.
     */
    public function changePassword(Rider $rider, ?string $current, string $password): array
    {
        if ($rider->password && ($current === null || !Hash::check($current, $rider->password))) {
            throw ApiException::make(422, 'wrong_password', ['current_password' => [__('api.errors.wrong_password')]]);
        }

        try {
            $tokenId = $rider->currentAccessToken()?->getKey();
            DB::transaction(function () use ($rider, $password, $tokenId) {
                $rider->tokens()->when($tokenId, fn($q) => $q->whereKeyNot($tokenId))->delete();
                $rider->forceFill([
                    'password' => $password, // "hashed" cast
                    'setup_code_hash' => null,
                    'setup_code_expires_at' => null,
                    'setup_code_attempts' => 0,
                ])->save();
            });
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }

        ActivityLogger::log(
            'rider_password_changed',
            'Rider changed their password in the app',
            $rider,
            [],
            ['type' => 'rider', 'id' => $rider->id, 'name' => $rider->full_name],
            'auth',
        );

        return ['success' => true];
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
        AppSwitch::ensureRiderAllowed($rider);

        return $rider;
    }
}
