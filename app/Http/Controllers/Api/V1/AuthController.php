<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\RiderResource;
use App\Services\Api\AuthService;
use App\Support\ApiDate;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends ApiController
{
    /**
     * Local form, 0 + 9 digits starting 09 (Zain, MTN) or 01 (Sudani): 0912345678. +249912345678 and the other
     * common forms are accepted too and turned into the local form first (Phone::normalizeInput).
     */
    public const PHONE_RULE = ['required', 'string', 'regex:' . Phone::PATTERN];

    public function __construct(protected AuthService $service)
    {
    }

    public function requestCode(Request $request): JsonResponse
    {
        Phone::normalizeInput($request);
        $data = $request->validate(['phone' => self::PHONE_RULE]);

        $result = $this->ensureSuccess($this->service->requestCode($data['phone']));

        return $this->data($result['data']);
    }

    public function verifyCode(Request $request): JsonResponse
    {
        Phone::normalizeInput($request);
        $data = $request->validate([
            'phone' => self::PHONE_RULE,
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'device_id' => self::DEVICE_RULE,
        ]);

        $result = $this->ensureSuccess($this->service->verifyCode($data['phone'], $data['code'], $data['device_id'] ?? null));

        return $this->signedIn($request, $result);
    }

    /** Phone number + password (the app). Email + password still works for older app versions. */
    public function login(Request $request): JsonResponse
    {
        Phone::normalizeInput($request);
        $data = $request->validate([
            'phone' => ['required_without:email', 'nullable', 'string', 'regex:' . Phone::ANY_PATTERN],
            'email' => ['required_without:phone', 'nullable', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:255'],
            'device_id' => self::DEVICE_RULE,
        ]);

        $result = $this->ensureSuccess($this->service->login(
            $data['phone'] ?? null, $data['email'] ?? null, $data['password'], $data['device_id'] ?? null,
        ));

        return $this->signedIn($request, $result);
    }

    /**
     * First sign-in, step 1: the phone number on file + the email on file (no password set yet), or the phone
     * number + a setup code from the club. Older apps send email + code. {"data": null} when right.
     */
    public function checkSetupCode(Request $request): JsonResponse
    {
        Phone::normalizeInput($request);
        $data = $request->validate(self::setupRules());
        $this->service->checkSetupCode($data['email'] ?? null, $data['code'] ?? null, $data['phone'] ?? null);

        return $this->data(null);
    }

    /** Step 2: the same email + phone (or code) with the new password; answers like login. */
    public function setPassword(Request $request): JsonResponse
    {
        Phone::normalizeInput($request);
        $data = $request->validate(self::setupRules() + [
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'device_id' => self::DEVICE_RULE,
        ]);

        $result = $this->ensureSuccess($this->service->setPassword(
            $data['email'] ?? null, $data['code'] ?? null, $data['password'], $data['device_id'] ?? null, $data['phone'] ?? null,
        ));

        return $this->signedIn($request, $result);
    }

    /** The phone's own id (Android ID): one phone per rider. Optional for older app versions. */
    private const DEVICE_RULE = ['nullable', 'string', 'max:128'];

    /** Two of: phone number, email, 6-digit setup code (phone + email, phone + code, or email + code). */
    private static function setupRules(): array
    {
        return [
            'phone' => ['required_without:email', 'nullable', 'string', 'regex:' . Phone::ANY_PATTERN],
            'email' => ['required_without:code', 'nullable', 'string', 'email', 'max:191'],
            'code' => ['nullable', 'string', 'regex:/^\d{6}$/'],
        ];
    }

    /** {token, expires_at, rider}: the same answer for every way of signing in. */
    private function signedIn(Request $request, array $result): JsonResponse
    {
        return $this->data([
            'token' => $result['token'],
            'expires_at' => ApiDate::dateTime($result['expires_at']),
            'rider' => RiderResource::brief($result['rider'])->resolve($request),
        ]);
    }

    /** Signed in: change the password. current_password is needed when the account has one. {"data": null}. */
    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);
        $this->ensureSuccess($this->service->changePassword($this->rider($request), $data['current_password'] ?? null, $data['password']));

        return $this->data(null);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->validate(['device_token' => ['nullable', 'string', 'max:4096']]);
        $this->service->logout($this->rider($request), $request->input('device_token'));

        return $this->data(null);
    }
}
