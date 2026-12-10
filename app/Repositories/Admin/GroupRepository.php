<?php

namespace App\Repositories\Admin;

use App\Models\Admin;
use App\Models\Group;
use App\Models\Rider;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Throwable;

class GroupRepository
{
    public function getGroups(int $perPage = 15): LengthAwarePaginator
    {
        return Group::with('coach:id,name')->withCount('riders')->orderBy('name_en')->paginate($perPage);
    }

    public function getGroup(int $id): Group
    {
        return Group::with('riders:id')->findOrFail($id);
    }

    public function saveGroup(?int $id, array $data): array
    {
        try {
            DB::transaction(function () use ($id, $data) {
                $group = $id ? Group::findOrFail($id) : new Group();
                $group->fill(Arr::except($data, ['rider_ids']));
                $group->save();
                $group->riders()->sync($data['rider_ids'] ?? []);
            });

            return ['success' => true, 'message' => __($id ? 'admin.groups.updated' : 'admin.groups.created')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    public function deleteGroup(int $id): array
    {
        try {
            Group::findOrFail($id)->delete();

            return ['success' => true, 'message' => __('admin.groups.deleted')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.delete_failed')];
        }
    }

    public function coachOptions()
    {
        return Admin::where('is_active', true)->whereIn('role', ['super_admin', 'coach'])->orderBy('name')->get(['id', 'name']);
    }

    public function riderOptions()
    {
        return Rider::where('status', 'approved')->orderBy('full_name')->get(['id', 'full_name', 'phone']);
    }
}
