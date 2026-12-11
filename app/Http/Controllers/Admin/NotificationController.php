<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\Admin\NotificationService;
use App\Support\Push\FcmPushSender;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Notifications to riders: the app inbox and push to their phones. */
class NotificationController extends Controller
{
    public function __construct(protected NotificationService $notificationService)
    {
    }

    public function index()
    {
        $notifications = $this->notificationService->getNotifications();
        $notifications->getCollection()->each(fn(Notification $n) => $n->setAttribute('audience_label', $this->notificationService->audienceLabel($n)));

        return view('admin.notifications.index', [
            'notifications' => $notifications,
            'pushMissing' => FcmPushSender::credentialsMissing(),
            // PUSH_DRIVER=log: messages reach the app inbox only, never the phone's notification centre.
            'pushLogOnly' => config('services.push.driver') !== 'fcm',
        ]);
    }

    public function show(int $id)
    {
        $notification = $this->notificationService->getNotification($id);

        return view('admin.notifications.show', [
            'notification' => $notification,
            'audience' => $this->notificationService->audienceLabel($notification),
            'recipients' => $this->notificationService->getRecipients($notification),
        ]);
    }

    /** ?riders[]=5 or ?groups[]=2 preselects the audience (links from a rider or a group). */
    public function create(Request $request)
    {
        $riders = array_map('intval', (array) $request->query('riders', []));
        $groups = array_map('intval', (array) $request->query('groups', []));

        return view('admin.notifications.form', [
            'groups' => $this->notificationService->groupOptions(),
            'riders' => $this->notificationService->riderOptions(),
            'preselected' => [
                'audience_type' => $riders ? 'riders' : ($groups ? 'groups' : 'approved'),
                'rider_ids' => $riders,
                'group_ids' => $groups,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title_en' => ['required', 'string', 'max:191'],
            'title_ar' => ['required', 'string', 'max:191'],
            'body_en' => ['nullable', 'string', 'max:2000'],
            'body_ar' => ['nullable', 'string', 'max:2000'],
            'link_url' => ['nullable', 'url:https', 'max:500'],
            'type' => ['required', Rule::in(['general', 'training'])],
            'audience_type' => ['required', Rule::in(Notification::AUDIENCES)],
            'group_ids' => ['exclude_unless:audience_type,groups', 'required', 'array', 'min:1'],
            'group_ids.*' => ['integer', 'exists:tbl_groups,id'],
            'rider_ids' => ['exclude_unless:audience_type,riders', 'required', 'array', 'min:1', 'max:1000'],
            'rider_ids.*' => ['integer', 'exists:tbl_riders,id'],
        ]);

        $result = $this->notificationService->send($data);

        return isset($result['notification'])
            ? $this->redirectWith($result, 'admin.notifications.show', [$result['notification']->id])
            : $this->redirectWith($result, 'admin.notifications.index');
    }

    public function resend(int $id)
    {
        return $this->redirectWith($this->notificationService->resendPush($id), 'admin.notifications.show', [$id]);
    }

    public function destroy(int $id)
    {
        return $this->redirectWith($this->notificationService->deleteNotification($id), 'admin.notifications.index');
    }
}
