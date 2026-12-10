<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\GroupService;
use Illuminate\Http\Request;

class GroupController extends Controller
{
    public function __construct(protected GroupService $groupService)
    {
    }

    public function index()
    {
        return view('admin.groups.index', ['groups' => $this->groupService->getGroups()]);
    }

    public function create()
    {
        return $this->form(null);
    }

    public function edit(int $id)
    {
        return $this->form($this->groupService->getGroup($id));
    }

    public function store(Request $request)
    {
        return $this->redirectWith($this->groupService->saveGroup(null, $this->validated($request)), 'admin.groups.index');
    }

    public function update(Request $request, int $id)
    {
        return $this->redirectWith($this->groupService->saveGroup($id, $this->validated($request)), 'admin.groups.index');
    }

    public function destroy(int $id)
    {
        return $this->redirectWith($this->groupService->deleteGroup($id), 'admin.groups.index');
    }

    private function form($group)
    {
        return view('admin.groups.form', [
            'group' => $group,
            'coaches' => $this->groupService->coachOptions(),
            'riders' => $this->groupService->riderOptions(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:150'],
            'name_ar' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'coach_id' => ['nullable', 'integer', 'exists:tbl_admins,id'],
            'is_active' => ['required', 'boolean'],
            'rider_ids' => ['nullable', 'array'],
            'rider_ids.*' => ['integer', 'exists:tbl_riders,id'],
        ]);
        $data['rider_ids'] ??= [];

        return $data;
    }
}
