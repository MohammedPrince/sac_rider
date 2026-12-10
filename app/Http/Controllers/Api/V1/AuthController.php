<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\RiderResource;
use App\Services\Api\AuthService;
use App\Support\ApiDate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends ApiController
{
    /** +249 then 9 digits, starting with 9 (Zain, MTN) or 1 (Sudani). The app normalises before sending. */
    public const PHONE_RULE = ['required', 'string', 'regex:/^\+249[19]\d{8}$/'];

    public function __construct(protected AuthService $service)
    {
    }

    public function requestCode(Request $request): JsonResponse
    {
        $data = $request->validate(['phone' => self::PHONE_RULE]);

        $result = $this->ensureSuccess($this->service->requestCode($data['phone']));

        return $this->data($result['data']);
    }

    public function verifyCode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => self::PHONE_RULE,
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
            'device_id' => self::DEVICE_RULE,
        ]);

        $result = $this->ensureSuccess($this->service->verifyCode($data['phone'], $data['code'], $data['device_id'] ?? null));

        return $this->signedIn($request, $result);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:255'],
            'device_id' => self::DEVICE_RULE,
        ]);

        $result = $this->ensureSuccess($this->service->login($data['email'], $data['password'], $data['device_id'] ?? null));

        return $this->signedIn($request, $result);
    }

    /** First sign-in, step 1: is this email + setup code right? {"data": null} when it is. */
    public function checkSetupCode(Request $request): JsonResponse
    {
        $data = $request->validate(self::SETUP_RULES);
        $this->service->checkSetupCode($data['email'], $data['code']);

        return $this->data(null);
    }

    /** Step 2: email + code + the new password; answers like login. */
    public function setPassword(Request $request): JsonResponse
    {
        $data = $request->validate(self::SETUP_RULES + [
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'device_id' => self::DEVICE_RULE,
        ]);

        $result = $this->ensureSuccess(
            $this->service->setPassword($data['email'], $data['code'], $data['password'], $data['device_id'] ?? null)
        );

        return $this->signedIn($request, $result);
    }

    /** The phone's own id (Android ID): one phone per rider. Optional for older app versions. */
    private const DEVICE_RULE = ['nullable', 'string', 'max:128'];

    private const SETUP_RULES = [
        'email' => ['required', 'string', 'email', 'max:191'],
        'code' => ['required', 'string', 'regex:/^\d{6}$/'],
    ];

    /** {token, expires_at, rider}: the same answer for every way of signing in. */
    private function signedIn(Request $request, array $result): JsonResponse
    {
        return $this->data([
            'token' => $result['token'],
            'expires_at' => ApiDate::dateTime($result['expires_at']),
            'rider' => RiderResource::brief($result['rider'])->resolve($request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->validate(['device_token' => ['nullable', 'string', 'max:4096']]);
        $this->service->logout($this->rider($request), $request->input('device_token'));

        return $this->data(null);
    }
}
