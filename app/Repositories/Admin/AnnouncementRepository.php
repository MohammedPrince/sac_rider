<?php

namespace App\Repositories\Admin;

use App\Models\Announcement;
use App\Models\Group;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Throwable;

class AnnouncementRepository
{
    public function __construct(protected NotificationRepository $notifications)
    {
    }

    public function getAnnouncements(int $perPage = 15): LengthAwarePaginator
    {
        return Announcement::with('group:id,name_en,name_ar')
            ->withMax('notifications as last_pushed_at', 'created_at')
            ->latest()
            ->paginate($perPage);
    }

    public function getAnnouncement(int $id): Announcement
    {
        return Announcement::findOrFail($id);
    }

    /** Saves; with $push (and published) also notifies the audience in the app and on their phones. */
    public function saveAnnouncement(?int $id, array $data, bool $push = false): array
    {
        try {
            $announcement = $id ? Announcement::findOrFail($id) : new Announcement(['created_by' => Auth::guard('admin')->id()]);
            $announcement->fill($data);
            $announcement->save();
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }

        $message = __($id ? 'admin.announcements.updated' : 'admin.announcements.created');
        if (!$push) {
            return ['success' => true, 'message' => $message];
        }

        $sent = $this->notifications->sendAnnouncement($announcement);

        // The announcement is saved either way; say what happened to the push.
        return ['success' => true, 'message' => $message . ' ' . $sent['message']];
    }

    public function pushAnnouncement(int $id): array
    {
        return $this->notifications->sendAnnouncement(Announcement::findOrFail($id));
    }

    public function deleteAnnouncement(int $id): array
    {
        try {
            Announcement::findOrFail($id)->delete();

            return ['success' => true, 'message' => __('admin.announcements.deleted')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.delete_failed')];
        }
    }

    public function groupOptions()
    {
        return Group::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar']);
    }
}
