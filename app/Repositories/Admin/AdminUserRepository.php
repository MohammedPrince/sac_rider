<?php

namespace App\Repositories\Admin;

use App\Models\ActivityLog;
use App\Models\Admin;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Throwable;

class AdminUserRepository
{
    public function getAdmins(int $perPage = 15): LengthAwarePaginator
    {
        return Admin::orderBy('name')->paginate($perPage);
    }

    public function getAdmin(int $id): Admin
    {
        return Admin::findOrFail($id);
    }

    public function saveAdmin(?int $id, array $data, int $currentAdminId): array
    {
        try {
            $admin = $id ? Admin::findOrFail($id) : new Admin();

            // Nobody locks themselves out: own role and status stay as they are.
            if ($id === $currentAdminId) {
                unset($data['role'], $data['is_active']);
            }
            if (empty($data['password'])) {
                unset($data['password']);
            }

            $admin->fill($data);
            $admin->save();

            return ['success' => true, 'message' => __($id ? 'admin.admins.updated' : 'admin.admins.created')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    public function deleteAdmin(int $id, int $currentAdminId): array
    {
        if ($id === $currentAdminId) {
            return ['success' => false, 'message' => __('admin.admins.cannot_delete_self')];
        }

        try {
            Admin::findOrFail($id)->delete();

            return ['success' => true, 'message' => __('admin.admins.deleted')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.delete_failed')];
        }
    }

    public function getLogs(?string $category, ?string $search, int $perPage = 25): LengthAwarePaginator
    {
        return ActivityLog::query()
            ->when($category, fn($q) => $q->where('category', $category))
            ->when($search, fn($q) => $q->where(fn($q) => $q
                ->where('description', 'like', "%{$search}%")
                ->orWhere('actor_name', 'like', "%{$search}%")))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
