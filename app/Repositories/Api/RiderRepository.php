<?php

namespace App\Repositories\Api;

use App\Exceptions\ApiException;
use App\Models\PlanAssignment;
use App\Models\Rider;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class RiderRepository
{
    public function __construct(protected StravaRepository $strava)
    {
    }

    /**
     * The rider deletes their account from the app (Google Play requires it). Soft delete: the row and the rides
     * stay for the club (an admin can see it in the activity log), but the rider can no longer sign in, every phone
     * is signed out, pushes stop and Strava is disconnected. current_password is needed when the account has one.
     */
    public function deleteAccount(Rider $rider, ?string $password): array
    {
        if ($rider->password && ($password === null || !Hash::check($password, $rider->password))) {
            throw ApiException::make(422, 'wrong_password', ['current_password' => [__('api.errors.wrong_password')]]);
        }

        try {
            $this->strava->disconnect($rider);
            DB::transaction(function () use ($rider) {
                $rider->tokens()->delete();
                $rider->devices()->delete();
                $rider->delete();
            });
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }

        ActivityLogger::log(
            'rider_deleted_account',
            'Rider deleted their account in the app',
            $rider,
            [],
            ['type' => 'rider', 'id' => $rider->id, 'name' => $rider->full_name],
            'auth',
        );

        return ['success' => true];
    }

    /** The rider's latest assignment: their own or one of their groups'. */
    public function activeAssignment(Rider $rider): ?PlanAssignment
    {
        $groupIds = $rider->groupIds();

        return PlanAssignment::query()
            ->whereHas('plan')
            ->where(fn($q) => $q->where('rider_id', $rider->id)->orWhereIn('group_id', $groupIds))
            ->latest('id')
            ->first();
    }

    /** Training profile only; full_name and phone are changed by an admin. null clears a value. */
    public function updateProfile(Rider $rider, array $data): array
    {
        try {
            $rider->forceFill($data)->save();

            return ['success' => true, 'rider' => $rider->refresh()];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false];
        }
    }
}
