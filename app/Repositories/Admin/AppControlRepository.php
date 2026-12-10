<?php

namespace App\Repositories\Admin;

use App\Models\Rider;
use App\Support\ActivityLogger;
use App\Support\AppSwitch;
use Illuminate\Support\Collection;
use Throwable;

/** App on/off for every rider (super admins). One rider's switch lives in RiderRepository::setAppAccess. */
class AppControlRepository
{
    public function settings(): array
    {
        return AppSwitch::settings();
    }

    /** Riders the app is turned off for, one by one. */
    public function ridersWithAppOff(): Collection
    {
        return Rider::where('app_enabled', false)->orderBy('full_name')->get(['id', 'full_name', 'phone', 'status', 'updated_at']);
    }

    public function update(bool $enabled, ?string $messageEn, ?string $messageAr): array
    {
        try {
            $was = AppSwitch::isOn();
            AppSwitch::set($enabled, $messageEn, $messageAr);

            if ($was !== $enabled) {
                ActivityLogger::log(
                    $enabled ? 'app_turned_on' : 'app_turned_off',
                    $enabled ? 'Turned the rider app on for every rider' : 'Turned the rider app off for every rider',
                );
            }

            return ['success' => true, 'message' => __($enabled ? 'admin.app_control.saved_on' : 'admin.app_control.saved_off')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }
}
