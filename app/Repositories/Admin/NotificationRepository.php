<?php

namespace App\Repositories\Admin;

use App\Jobs\SendNotificationPush;
use App\Models\Announcement;
use App\Models\Group;
use App\Models\Notification;
use App\Models\Rider;
use App\Models\RiderNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Notifications to riders: an inbox row per rider (shown in the app) and a push to their phones.
 * Rejected and suspended riders never receive anything.
 */
class NotificationRepository
{
    public function getNotifications(int $perPage = 15): LengthAwarePaginator
    {
        return Notification::with('creator:id,name')
            ->withCount(['recipients as read_count' => fn($q) => $q->whereNotNull('read_at')])
            ->latest()
            ->paginate($perPage);
    }

    public function getNotification(int $id): Notification
    {
        return Notification::with(['creator:id,name', 'announcement:id,title_en,title_ar'])
            ->withCount(['recipients as read_count' => fn($q) => $q->whereNotNull('read_at')])
            ->findOrFail($id);
    }

    public function getRecipients(Notification $notification, int $perPage = 25): LengthAwarePaginator
    {
        return $notification->recipients()
            ->with('rider:id,full_name,status')
            ->orderByRaw('read_at IS NULL')
            ->latest('read_at')
            ->paginate($perPage);
    }

    /** Group and rider names for the audience column. */
    public function audienceLabel(Notification $notification): string
    {
        $ids = $notification->audience_ids ?? [];

        return match ($notification->audience_type) {
            'groups' => Group::whereIn('id', $ids)->get(['id', 'name_en', 'name_ar'])->map->tr('name')->join('، '),
            'riders' => trans_choice('admin.notifications.n_riders', count($ids), ['count' => count($ids)]),
            default => __('admin.notifications.audience_' . $notification->audience_type),
        };
    }

    public function groupOptions(): Collection
    {
        return Group::where('is_active', true)->withCount('riders')->orderBy('name_en')->get(['id', 'name_en', 'name_ar']);
    }

    /** Riders the coach can pick by name: only those whose phone receives push (an active device token). */
    public function riderOptions(): Collection
    {
        return Rider::whereNotIn('status', ['rejected', 'suspended'])
            ->whereHas('devices', fn($q) => $q->where('is_active', true))
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'status']);
    }

    /**
     * Create the inbox rows and queue the push.
     *
     * @param array{title_en: string, title_ar: string, body_en?: ?string, body_ar?: ?string, link_url?: ?string,
     *              audience_type: string, group_ids?: int[], rider_ids?: int[], type?: string, announcement_id?: ?int} $data
     */
    public function send(array $data): array
    {
        try {
            $ids = match ($data['audience_type']) {
                'groups' => array_values(array_unique(array_map('intval', $data['group_ids'] ?? []))),
                'riders' => array_values(array_unique(array_map('intval', $data['rider_ids'] ?? []))),
                default => null,
            };
            $riderIds = $this->recipientIds($data['audience_type'], $ids ?? []);
            if ($riderIds->isEmpty()) {
                return ['success' => false, 'message' => __('admin.notifications.no_recipients')];
            }

            $notification = DB::transaction(function () use ($data, $ids, $riderIds) {
                $notification = Notification::create([
                    'type' => $data['type'] ?? 'general',
                    'announcement_id' => $data['announcement_id'] ?? null,
                    'title_en' => $data['title_en'],
                    'title_ar' => $data['title_ar'],
                    'body_en' => $data['body_en'] ?? null,
                    'body_ar' => $data['body_ar'] ?? null,
                    'link_url' => $data['link_url'] ?? null,
                    'audience_type' => $data['audience_type'],
                    'audience_ids' => $ids,
                    'status' => 'queued',
                    'recipients_count' => $riderIds->count(),
                    'created_by' => Auth::guard('admin')->id(),
                ]);

                $now = now();
                foreach ($riderIds->chunk(500) as $chunk) {
                    RiderNotification::insert($chunk->map(fn($riderId) => [
                        'notification_id' => $notification->id,
                        'rider_id' => $riderId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ])->all());
                }

                return $notification;
            });

            SendNotificationPush::dispatch($notification->id)->afterCommit();

            return [
                'success' => true,
                'message' => trans_choice('admin.notifications.sent', $riderIds->count(), ['count' => $riderIds->count()]),
                'notification' => $notification,
            ];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.notifications.send_failed')];
        }
    }

    /** Push a published announcement: to its group, or to the whole club. */
    public function sendAnnouncement(Announcement $announcement): array
    {
        if (!$announcement->is_published) {
            return ['success' => false, 'message' => __('admin.notifications.announcement_not_published')];
        }

        $excerpt = fn(?string $text) => $text ? Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($text))), 240) : null;
        $when = fn(string $locale) => $announcement->event_at
            ? $announcement->event_at->locale($locale)->translatedFormat('j M, H:i') . ($announcement->location ? ' · ' . $announcement->location : '')
            : null;

        return $this->send([
            'type' => 'announcement',
            'announcement_id' => $announcement->id,
            'title_en' => $announcement->title_en,
            'title_ar' => $announcement->title_ar,
            'body_en' => $excerpt($announcement->body_en) ?? $when('en'),
            'body_ar' => $excerpt($announcement->body_ar) ?? $when('ar'),
            'audience_type' => $announcement->group_id ? 'groups' : 'all',
            'group_ids' => $announcement->group_id ? [$announcement->group_id] : [],
        ]);
    }

    /** Push again to the phones (the inbox rows stay as they are). */
    public function resendPush(int $id): array
    {
        try {
            $notification = Notification::findOrFail($id);
            $notification->update(['status' => 'queued']);
            SendNotificationPush::dispatch($notification->id);

            return ['success' => true, 'message' => __('admin.notifications.resent')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.notifications.send_failed')];
        }
    }

    /** Removes it from every inbox. */
    public function deleteNotification(int $id): array
    {
        try {
            Notification::findOrFail($id)->delete();

            return ['success' => true, 'message' => __('admin.notifications.deleted')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.delete_failed')];
        }
    }

    /** Rider ids for an audience. Rejected and suspended riders are left out. */
    private function recipientIds(string $audience, array $ids): Collection
    {
        $query = Rider::query()->whereNotIn('status', ['rejected', 'suspended']);

        match ($audience) {
            'all' => null,
            'approved' => $query->where('status', 'approved'),
            'groups' => $query->whereHas('groups', fn($q) => $q->whereIn('tbl_groups.id', $ids ?: [0])),
            'riders' => $query->whereIn('id', $ids ?: [0])->whereHas('devices', fn($q) => $q->where('is_active', true)),
        };

        return $query->orderBy('id')->pluck('id');
    }
}
