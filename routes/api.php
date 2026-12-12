<?php

use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AppStatusController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EnrolmentController;
use App\Http\Controllers\Api\V1\LeaderboardController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PlanController;
use App\Http\Controllers\Api\V1\RideController;
use App\Http\Controllers\Api\V1\RiderController;
use App\Http\Controllers\Api\V1\StravaController;
use Illuminate\Support\Facades\Route;

/*
| Rider API v1, prefix /api/v1 (bootstrap/app.php). Contract: SAC_App/docs/RIDER_API.md.
| Every 2xx answer is {"data": ...}; errors are {"message", "reason", "errors"} (ApiExceptionRenderer).
*/

// Is the app on? Token optional. Answers even while the club has turned the app off (EnsureAppEnabled skips it).
Route::get('app/status', [AppStatusController::class, 'show'])->middleware('throttle:rider-api');

// Sign-in with email + password (no token). Tokens last 1 year (services.rider_api.token_days).
Route::post('rider/login', [AuthController::class, 'login'])->middleware('throttle:rider-login');

// First sign-in (or after the club resets the password): email + setup code from the club, then a new password.
Route::post('rider/setup/check', [AuthController::class, 'checkSetupCode'])->middleware('throttle:rider-login');
Route::post('rider/setup/password', [AuthController::class, 'setPassword'])->middleware('throttle:rider-login');

// Sign-in with a one-time code (no token).
Route::post('rider/otp/request', [AuthController::class, 'requestCode'])->middleware('throttle:otp-request');
Route::post('rider/otp/verify', [AuthController::class, 'verifyCode'])->middleware('throttle:otp-verify');

Route::middleware('throttle:rider-api')->group(function () {
    // Token optional: visitors get the public part.
    Route::get('plans', [PlanController::class, 'index']);
    Route::get('plans/{id}', [PlanController::class, 'show'])->whereNumber('id');
    Route::get('announcements', [AnnouncementController::class, 'index']);

    Route::middleware(['auth:sanctum', 'rider.active'])->prefix('rider')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('password', [AuthController::class, 'changePassword'])->middleware('throttle:rider-login');
        Route::delete('account', [RiderController::class, 'deleteAccount'])->middleware('throttle:rider-login');
        Route::get('main-data', [RiderController::class, 'mainData']);
        Route::get('profile', [RiderController::class, 'profile']);
        Route::patch('profile', [RiderController::class, 'updateProfile']);

        Route::delete('enrolments/{id}', [EnrolmentController::class, 'destroy'])->whereNumber('id');

        // This week's club leaderboard (4.10): members only, names only.
        Route::get('leaderboard', [LeaderboardController::class, 'index']);

        // Push devices and the notification inbox (4.9). Pending riders receive club news too.
        Route::post('devices', [NotificationController::class, 'registerDevice']);
        Route::delete('devices', [NotificationController::class, 'removeDevice']);
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::get('notifications/{id}', [NotificationController::class, 'show'])->whereNumber('id');
        Route::post('notifications/{id}/read', [NotificationController::class, 'markRead'])->whereNumber('id');

        // Pending riders may browse, not train: 403 not_approved.
        Route::middleware('rider.approved')->group(function () {
            Route::post('enrolments', [EnrolmentController::class, 'store']);
            Route::post('rides', [RideController::class, 'store']);

            // Strava (4.8): the server holds the tokens and uploads; the app only opens Strava's login page.
            Route::get('strava', [StravaController::class, 'show']);
            Route::post('strava/authorize', [StravaController::class, 'authorizeUrl']);
            Route::post('strava/connect', [StravaController::class, 'connect']);
            Route::patch('strava', [StravaController::class, 'update']);
            Route::delete('strava', [StravaController::class, 'destroy']);
            Route::post('rides/{clientRideId}/strava', [StravaController::class, 'upload'])
                ->where('clientRideId', '[A-Za-z0-9._-]{1,40}')
                ->middleware('throttle:strava-upload');
        });
    });
});
