<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AppControlController;
use App\Http\Controllers\Admin\AppReleaseController;
use App\Http\Controllers\Admin\ServerToolsController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RiderController;
use App\Http\Controllers\Admin\RiderImportController;
use App\Http\Controllers\Admin\WorkoutController;
use App\Http\Controllers\Site\DownloadController;
use App\Http\Controllers\Site\LandingController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
| The landing page for the SAC Rider app. Visits are counted (count.visit, no IPs stored).
*/

Route::get('/', [LandingController::class, 'index'])->middleware('count.visit')->name('home');

// The APK chosen in the admin panel (App & downloads): landing page and the app's update prompt.
Route::get('/download/android', [DownloadController::class, 'android'])->middleware('throttle:30,1')->name('download.android');

// For search engines: public pages only (never the admin panel).
// Privacy policy, terms of use and the rider guide (linked from the app and the Play listing).
Route::controller(PageController::class)->group(function () {
    Route::get('/privacy', 'privacy')->name('privacy');
    Route::get('/terms', 'terms')->name('terms');
    Route::get('/guide', 'guide')->name('guide');
});

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
| Roles: super_admin (everything), coach (training and riders), viewer (read only).
| Pages are open to every signed-in admin; changes need admin.role:super_admin,coach.
*/

Route::prefix('admin')->name('admin.')->group(function () {

    // /admin -> dashboard when logged in, otherwise the login page
    Route::get('/', function () {
        return auth('admin')->check()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('admin.login');
    })->name('index');

    // Authentication
    Route::controller(AdminAuthController::class)->group(function () {
        Route::get('/login', 'showLogin')->name('login');
        Route::post('/login', 'login')->middleware('throttle:10,1')->name('login.submit');
    });

    Route::middleware('admin.auth')->group(function () {

        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Riders: approve sign-ups, training profile, groups, rides
        Route::prefix('riders')->name('riders.')->controller(RiderController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'show')->whereNumber('id')->name('show');

            // The club's member list (Baserow CSV export).
            Route::middleware('admin.role:super_admin')->controller(RiderImportController::class)->group(function () {
                Route::get('/import', 'create')->name('import');
                Route::post('/import', 'store')->name('import.store');
            });

            Route::middleware('admin.role:super_admin,coach')->group(function () {
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::post('/{id}/status', 'changeStatus')->whereNumber('id')->name('status');
                Route::post('/{id}/app-access', 'appAccess')->whereNumber('id')->name('app-access');
                Route::post('/{id}/password', 'changePassword')->whereNumber('id')->name('password');
                Route::post('/{id}/reset-password', 'resetPassword')->whereNumber('id')->name('reset-password');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->middleware('admin.role:super_admin')->name('destroy');
                Route::delete('/', 'destroyMany')->middleware('admin.role:super_admin')->name('destroy-many');
            });
        });

        // Training groups (e.g. Beginners, Race team)
        Route::prefix('groups')->name('groups.')->controller(GroupController::class)->group(function () {
            Route::get('/', 'index')->name('index');

            Route::middleware('admin.role:super_admin,coach')->group(function () {
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
        });

        // Workout library and builder
        Route::prefix('workouts')->name('workouts.')->controller(WorkoutController::class)->group(function () {
            Route::get('/', 'index')->name('index');

            Route::middleware('admin.role:super_admin,coach')->group(function () {
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::post('/{id}/duplicate', 'duplicate')->whereNumber('id')->name('duplicate');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
        });

        // Training plans: week x day calendar of workouts, assigned to riders or groups
        Route::prefix('plans')->name('plans.')->controller(PlanController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'show')->whereNumber('id')->name('show');

            Route::middleware('admin.role:super_admin,coach')->group(function () {
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::post('/{id}/assign', 'assign')->whereNumber('id')->name('assign');
                Route::delete('/{id}/assign/{assignment}', 'unassign')->whereNumber(['id', 'assignment'])->name('unassign');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
        });

        // Rider performance reports (read only, every role)
        Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
            Route::get('/riders/{id}', 'rider')->whereNumber('id')->name('rider');
        });

        // Club announcements and group rides
        Route::prefix('announcements')->name('announcements.')->controller(AnnouncementController::class)->group(function () {
            Route::get('/', 'index')->name('index');

            Route::middleware('admin.role:super_admin,coach')->group(function () {
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::post('/{id}/push', 'push')->whereNumber('id')->middleware('throttle:10,1')->name('push');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
        });

        // Notifications to riders: app inbox + push to their phones
        Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{id}', 'show')->whereNumber('id')->name('show');

            Route::middleware('admin.role:super_admin,coach')->group(function () {
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
                Route::post('/{id}/resend', 'resend')->whereNumber('id')->middleware('throttle:10,1')->name('resend');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
        });

        // Rider app on/off for every rider: super admins only
        Route::middleware('admin.role:super_admin')->controller(AppControlController::class)->prefix('app-control')->name('app-control.')->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::put('/', 'update')->name('update');
        });

        // App & downloads: APK uploads, website download link, app update rules. Super admins only.
        Route::middleware('admin.role:super_admin')->controller(AppReleaseController::class)->prefix('app-releases')->name('app-releases.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::put('/settings', 'updateSettings')->name('settings');
            Route::post('/{id}/current', 'makeCurrent')->whereNumber('id')->name('current');
            Route::get('/{id}/download', 'download')->whereNumber('id')->name('download');
            Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        });

        // Server tools: health, database backups, artisan commands, jobs, log files. Super admins only.
        Route::middleware('admin.role:super_admin')->controller(ServerToolsController::class)->prefix('server-tools')->name('server-tools.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/command', 'runCommand')->middleware('throttle:20,1')->name('command');
            Route::post('/push-test', 'testPush')->middleware('throttle:10,1')->name('push-test');
            Route::post('/backups', 'createBackup')->middleware('throttle:5,1')->name('backups.store');
            Route::get('/backups/{name}', 'downloadBackup')->where('name', 'sac-\d{8}-\d{6}\.sql\.gz')->name('backups.download');
            Route::delete('/backups/{name}', 'deleteBackup')->where('name', 'sac-\d{8}-\d{6}\.sql\.gz')->name('backups.destroy');
            Route::post('/jobs/{uuid}/retry', 'retryJob')->name('jobs.retry');
            Route::delete('/jobs/{uuid}', 'forgetJob')->name('jobs.forget');
            Route::get('/logs', 'logs')->name('logs');
            Route::get('/logs/download', 'downloadLog')->name('logs.download');
            Route::delete('/logs', 'clearLog')->name('logs.clear');
        });

        // Admin accounts and activity log: super admins only
        Route::middleware('admin.role:super_admin')->controller(AdminUserController::class)->group(function () {
            Route::get('/logs', 'logs')->name('logs.index');

            Route::prefix('admins')->name('admins.')->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
                Route::put('/{id}', 'update')->whereNumber('id')->name('update');
                Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
            });
        });
    });
});
