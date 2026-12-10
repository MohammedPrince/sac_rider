<?php

namespace App\Repositories\Api;

use App\Models\Rider;
use App\Models\RiderDevice;
use App\Models\RiderNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Throwable;

/** The rider's inbox and the phones that receive push (RIDER_API.md 4.9). */
class NotificationRepository
{
    /** A rider keeps push on this many phones; older ones are switched off. */
    public const MAX_DEVICES = 5;

    /**
     * Register (or refresh) this phone's FCM token. A token that belonged to another rider
     * moves to this one: the phone changed hands and only the signed-in rider may get its pushes.
     */
    public function registerDevice(Rider $rider, array $data): array
    {
        try {
            DB::transaction(function () use ($rider, $data) {
                $device = RiderDevice::firstOrNew(['token_hash' => RiderDevice::hashToken($data['token'])]);
                $device->fill([
                    'rider_id' => $rider->id,
                    'fcm_token' => $data['token'],
                    'platform' => $data['platform'],
                    'device_name' => $data['device_name'] ?? null,
                    'lang' => $data['lang'] ?? ($rider->language === 'en' ? 'en' : 'ar'),
                    'is_active' => true,
                    'last_used_at' => now(),
                ])->save();

                $keep = $rider->devices()->where('is_active', true)->latest('last_used_at')->latest('id')
                    ->limit(self::MAX_DEVICES)->pluck('id');
                $rider->devices()->where('is_active', true)->whereNotIn('id', $keep)->update(['is_active' => false]);
            });

            return ['success' => true];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }
    }

    /** Sign-out or notifications turned off on the phone: no more pushes to it. */
    public function removeDevice(Rider $rider, string $token): void
    {
        $rider->devices()->where('token_hash', RiderDevice::hashToken($token))->delete();
    }

    public function inbox(Rider $rider, int $page, int $perPage = 20): LengthAwarePaginator
    {
        return $this->rows($rider)
            ->with('notification')
            ->latest('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function item(Rider $rider, int $notificationId): RiderNotification
    {
        return $this->rows($rider)->with('notification')->where('notification_id', $notificationId)->firstOrFail();
    }

    public function unreadCount(Rider $rider): int
    {
        return $this->rows($rider)->whereNull('read_at')->count();
    }

    public function markRead(Rider $rider, int $notificationId): void
    {
        $row = $this->rows($rider)->where('notification_id', $notificationId)->firstOrFail();
        if (!$row->read_at) {
            $row->update(['read_at' => now()]);
        }
    }

    public function markAllRead(Rider $rider): void
    {
        $this->rows($rider)->whereNull('read_at')->update(['read_at' => now()]);
    }

    /** The rider's inbox rows whose notification still exists (an admin may delete one). */
    private function rows(Rider $rider): HasMany|Builder
    {
        return $rider->inbox()->whereHas('notification');
    }
}
