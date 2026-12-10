<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AppControlService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Turn the rider app on or off for every rider, with the message riders see. Super admins only. */
class AppControlController extends Controller
{
    public function __construct(protected AppControlService $service)
    {
    }

    public function edit()
    {
        return view('admin.app-control.edit', [
            'settings' => $this->service->settings(),
            'ridersOff' => $this->service->ridersWithAppOff(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'enabled' => ['required', Rule::in(['0', '1'])],
            'message_en' => ['nullable', 'string', 'max:500'],
            'message_ar' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->redirectWith(
            $this->service->update($data['enabled'] === '1', $data['message_en'] ?? null, $data['message_ar'] ?? null),
            'admin.app-control.edit',
        );
    }
}
