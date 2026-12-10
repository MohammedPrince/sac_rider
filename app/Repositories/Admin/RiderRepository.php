<?php

namespace App\Repositories\Admin;

use App\Models\Group;
use App\Models\Rider;
use App\Repositories\Api\StravaRepository;
use App\Support\ActivityLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class RiderRepository
{
    public function __construct(protected StravaRepository $strava)
    {
    }

    public function getRiders(?string $status, ?string $search, int $perPage = 15): LengthAwarePaginator
    {
        return Rider::query()
            ->withCount('rides')
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("FIELD(status, 'pending', 'approved', 'suspended', 'rejected')")
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function statusCounts(): array
    {
        $counts = Rider::query()->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');

        return collect(Rider::STATUSES)->mapWithKeys(fn($s) => [$s => (int) ($counts[$s] ?? 0)])->all();
    }

    public function getRider(int $id): Rider
    {
        return Rider::with([
            'groups',
            'approver:id,name',
            'assignments.plan:id,title_en,title_ar,weeks',
            'rides' => fn($q) => $q->with('workout:id,title_en,title_ar')->latest('started_at')->limit(20),
        ])->withCount('rides')->findOrFail($id);
    }

    public function updateRider(int $id, array $data): array
    {
        try {
            $rider = Rider::findOrFail($id);

            DB::transaction(function () use ($rider, $data) {
                $rider->fill(Arr::except($data, ['group_ids', 'password', 'password_confirmation']));
                // Emails are matched lower-case when riders sign in.
                $rider->email = isset($data['email']) ? mb_strtolower(trim($data['email'])) : null;
                // App password: blank keeps the current one. A new one signs the rider out on every phone.
                if (!empty($data['password'])) {
                    $rider->password = $data['password'];
                    $rider->tokens()->delete();
                }
                $rider->save();
                $rider->groups()->sync($data['group_ids'] ?? []);
            });

            return ['success' => true, 'message' => __('admin.riders.updated')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    /** approve | reject | suspend | reactivate */
    public function changeStatus(int $id, string $action, ?string $note): array
    {
        $map = ['approve' => 'approved', 'reject' => 'rejected', 'suspend' => 'suspended', 'reactivate' => 'approved'];

        if (!isset($map[$action])) {
            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }

        try {
            $rider = Rider::findOrFail($id);
            $rider->status = $map[$action];

            if ($map[$action] === 'approved' && !$rider->approved_at) {
                $rider->approved_at = now();
                $rider->approved_by = Auth::guard('admin')->id();
            }
            if ($note !== null && $note !== '') {
                $rider->admin_note = $note;
            }

            $rider->save();

            ActivityLogger::log("rider_{$action}", ucfirst($action) . " rider \"{$rider->full_name}\"", $rider, ['note' => $note]);

            return ['success' => true, 'message' => __("admin.riders.status_done.{$action}")];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    /**
     * First sign-in or password reset: removes the app password, signs the rider out on every phone and makes a
     * one-time setup code (valid Rider::SETUP_CODE_DAYS days). The admin hands the code to the rider, who enters
     * email + code in the app and creates a new password. The code is shown once and stored hashed only.
     *
     * @return array{success: bool, message: string, code?: string}
     */
    public function resetPassword(int $id): array
    {
        try {
            $rider = Rider::findOrFail($id);
            if (!$rider->email) {
                return ['success' => false, 'message' => __('admin.riders.setup_needs_email')];
            }

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $hadPassword = (bool) $rider->password;

            DB::transaction(function () use ($rider, $code) {
                $rider->forceFill([
                    'password' => null,
                    'setup_code_hash' => Hash::make($code),
                    'setup_code_expires_at' => now()->addDays(Rider::SETUP_CODE_DAYS),
                    'setup_code_attempts' => 0,
                ])->save();
                $rider->tokens()->delete();
            });

            ActivityLogger::log(
                'rider_password_reset',
                ($hadPassword ? 'Reset the app password of' : 'Made a setup code for') . " rider \"{$rider->full_name}\"",
                $rider,
                [],
                null,
                'auth',
            );

            return ['success' => true, 'message' => __('admin.riders.setup_code_made'), 'code' => $code];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    public function deleteRider(int $id): array
    {
        try {
            $rider = Rider::findOrFail($id);
            // Deauthorize the club app on the rider's Strava account and forget the tokens.
            $this->strava->disconnect($rider);
            // Sign the rider out everywhere and stop pushes to their phones.
            $rider->tokens()->delete();
            $rider->devices()->delete();
            $rider->delete();

            return ['success' => true, 'message' => __('admin.riders.deleted')];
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
