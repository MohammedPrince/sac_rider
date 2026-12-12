<?php

namespace App\Repositories\Admin;

use App\Models\Group;
use App\Models\Rider;
use App\Repositories\Api\StravaRepository;
use App\Support\ActivityLogger;
use App\Support\Baserow\RegistrationForm;
use App\Support\Baserow\RegistrationFormException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class RiderRepository
{
    /** Registration answers that go to the Baserow form only and are never saved in tbl_riders. */
    public const REGISTRATION_ONLY = ['skill_level', 'emergency_name', 'emergency_phone', 'blood_type', 'medical_notes',
        'address', 'has_passport', 'passport_expiry', 'photo', 'terms'];

    public function __construct(protected StravaRepository $strava, protected RegistrationForm $registrationForm)
    {
    }

    /**
     * The club adds a member: the rider goes into tbl_riders and the full registration (with the photo) goes to the
     * club's Baserow form. Both or neither: if Baserow refuses, the new rider is rolled back. With an email, a setup
     * code is made at once so the rider can sign in for the first time.
     *
     * @return array{success: bool, message: string, id?: int, code?: ?string}
     */
    public function createRider(array $data, UploadedFile $photo): array
    {
        try {
            $rider = DB::transaction(function () use ($data, $photo) {
                $rider = new Rider(Arr::except($data, [...self::REGISTRATION_ONLY, 'group_ids', 'status']));
                $rider->email = isset($data['email']) ? mb_strtolower(trim($data['email'])) : null;
                $rider->city = RegistrationForm::CITY_NAMES[$data['city']];
                $rider->status = $data['status'];
                if ($rider->status === 'approved') {
                    $rider->approved_at = now();
                    $rider->approved_by = Auth::guard('admin')->id();
                }
                $rider->save();
                $rider->groups()->sync($data['group_ids'] ?? []);

                $this->registrationForm->submit(['email' => $rider->email] + $data, $photo);

                return $rider;
            });
        } catch (RegistrationFormException $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.riders.registration_failed')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }

        ActivityLogger::log('rider_added', "Added rider \"{$rider->full_name}\" and sent the registration form", $rider);

        // The rider signs in with the phone number; the code lets them set a password (needed without an email).
        $code = $this->resetPassword($rider->id)['code'] ?? null;

        return [
            'success' => true,
            'message' => __($code ? 'admin.riders.added_with_code' : 'admin.riders.added'),
            'id' => $rider->id,
            'code' => $code,
        ];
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
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 WHEN 'suspended' THEN 2 ELSE 3 END")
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
                $rider->save();
                $rider->groups()->sync($data['group_ids'] ?? []);
                // App password: blank keeps the current one. A new one signs the rider out on every phone.
                if (!empty($data['password'])) {
                    $this->applyPassword($rider, $data['password']);
                }
            });
            if (!empty($data['password'])) {
                $this->logPasswordChange($rider);
            }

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
     * The admin types a new app password for the rider (rider page, "App sign-in"). The rider signs in with their phone
     * number + this password; any setup code is cancelled and every phone is signed out.
     */
    public function changePassword(int $id, string $password): array
    {
        try {
            $rider = Rider::findOrFail($id);

            DB::transaction(fn() => $this->applyPassword($rider, $password));
            $this->logPasswordChange($rider);

            return ['success' => true, 'message' => __('admin.riders.password_changed')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    /** New password (hashed by the model cast), no setup code left, signed out everywhere. Call inside a transaction. */
    private function applyPassword(Rider $rider, string $password): void
    {
        $rider->forceFill([
            'password' => $password,
            'setup_code_hash' => null,
            'setup_code_expires_at' => null,
            'setup_code_attempts' => 0,
        ])->save();
        $rider->tokens()->delete();
    }

    private function logPasswordChange(Rider $rider): void
    {
        ActivityLogger::log('rider_password_changed', "Changed the app password of rider \"{$rider->full_name}\"", $rider, [], null, 'auth');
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

    /** The app on/off for one rider. Off: every request answers 403 app_disabled_rider; the rider stays signed in. */
    public function setAppAccess(int $id, bool $enabled): array
    {
        try {
            $rider = Rider::findOrFail($id);
            $rider->app_enabled = $enabled;
            $rider->save();

            return ['success' => true, 'message' => __($enabled ? 'admin.riders.app_turned_on' : 'admin.riders.app_turned_off')];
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

    /**
     * "Delete selected" on the riders list: each rider as deleteRider() does (Strava, tokens, devices, soft delete).
     * Riders already gone are skipped.
     */
    public function deleteRiders(array $ids): array
    {
        $deleted = 0;
        $failed = 0;
        foreach (Rider::whereIn('id', $ids)->pluck('id') as $id) {
            $this->deleteRider($id)['success'] ? $deleted++ : $failed++;
        }

        if ($deleted > 0) {
            ActivityLogger::log('riders_deleted', "Deleted {$deleted} riders from the list", null, ['count' => $deleted]);
        }

        return [
            'success' => $failed === 0 && $deleted > 0,
            'message' => $failed > 0
                ? __('admin.riders.bulk_deleted_some', ['count' => $deleted, 'failed' => $failed])
                : __('admin.riders.bulk_deleted', ['count' => $deleted]),
        ];
    }

    public function groupOptions()
    {
        return Group::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_ar']);
    }
}
