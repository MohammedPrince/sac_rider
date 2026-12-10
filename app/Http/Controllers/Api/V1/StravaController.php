<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\Api\StravaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** RIDER_API.md 4.8. Approved riders only (rider.approved). */
class StravaController extends ApiController
{
    public function __construct(protected StravaService $service)
    {
    }

    public function show(Request $request): JsonResponse
    {
        return $this->data($this->service->status($this->rider($request)));
    }

    public function authorizeUrl(Request $request): JsonResponse
    {
        return $this->data(['url' => $this->service->authorizeUrl($this->rider($request))]);
    }

    public function connect(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'max:255'],
            'scope' => ['required', 'string', 'max:255'],
        ]);

        $result = $this->ensureSuccess(
            $this->service->connect($this->rider($request), $data['code'], $data['state'], $data['scope'])
        );

        return $this->data($result['status']);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['auto_upload' => ['required', 'boolean']]);

        $result = $this->ensureSuccess($this->service->setAutoUpload($this->rider($request), (bool) $data['auto_upload']));

        return $this->data($result['status']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->service->disconnect($this->rider($request));

        return $this->data(null);
    }

    public function upload(Request $request, string $clientRideId): JsonResponse
    {
        return $this->data($this->service->upload($this->rider($request), $clientRideId));
    }
}
