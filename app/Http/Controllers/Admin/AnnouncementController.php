<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AnnouncementService;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function __construct(protected AnnouncementService $announcementService)
    {
    }

    public function index()
    {
        return view('admin.announcements.index', ['announcements' => $this->announcementService->getAnnouncements()]);
    }

    public function create()
    {
        return $this->form(null);
    }

    public function edit(int $id)
    {
        return $this->form($this->announcementService->getAnnouncement($id));
    }

    public function store(Request $request)
    {
        return $this->redirectWith(
            $this->announcementService->saveAnnouncement(null, $this->validated($request), $request->boolean('send_push')),
            'admin.announcements.index'
        );
    }

    public function update(Request $request, int $id)
    {
        return $this->redirectWith(
            $this->announcementService->saveAnnouncement($id, $this->validated($request), $request->boolean('send_push')),
            'admin.announcements.index'
        );
    }

    /** Notify the announcement's audience (app inbox + push). */
    public function push(int $id)
    {
        return $this->redirectWith($this->announcementService->pushAnnouncement($id), 'admin.announcements.index');
    }

    public function destroy(int $id)
    {
        return $this->redirectWith($this->announcementService->deleteAnnouncement($id), 'admin.announcements.index');
    }

    private function form($announcement)
    {
        return view('admin.announcements.form', [
            'announcement' => $announcement,
            'groups' => $this->announcementService->groupOptions(),
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title_en' => ['required', 'string', 'max:191'],
            'title_ar' => ['required', 'string', 'max:191'],
            'body_en' => ['nullable', 'string', 'max:5000'],
            'body_ar' => ['nullable', 'string', 'max:5000'],
            'event_at' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:191'],
            'group_id' => ['nullable', 'integer', 'exists:tbl_groups,id'],
            'is_published' => ['required', 'boolean'],
        ]);
    }
}
