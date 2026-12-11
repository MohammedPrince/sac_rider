<?php

namespace App\Repositories\Admin;

use App\Models\AppRelease;
use App\Support\ActivityLogger;
use App\Support\AppReleases;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;
use ZipArchive;

/** App & downloads (super admins): uploaded APKs, the website download link and the app's update rules. */
class AppReleaseRepository
{
    public function releases(): Collection
    {
        return AppRelease::with('creator:id,name')->latest('id')->get();
    }

    /**
     * Saves the APK and its row. $makeCurrent: the website and the update prompt hand it out from now on.
     * $requireIt: Android riders on an older version are asked to update (minimum version = this one).
     */
    public function upload(UploadedFile $file, string $version, ?string $notesEn, ?string $notesAr, bool $makeCurrent, bool $requireIt, bool $force): array
    {
        if (!$this->looksLikeApk($file->getRealPath())) {
            return ['success' => false, 'message' => __('admin.releases.not_apk')];
        }

        $dir = AppRelease::directory();
        $name = 'sac-rider-' . $version . '-' . Str::lower(Str::random(8)) . '.apk';

        try {
            if (!is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
            $file->move($dir, $name);
            $path = $dir . DIRECTORY_SEPARATOR . $name;

            $release = DB::transaction(function () use ($version, $name, $path, $notesEn, $notesAr, $makeCurrent, $requireIt, $force) {
                $release = AppRelease::create([
                    'platform' => 'android',
                    'version' => $version,
                    'file_name' => $name,
                    'size' => filesize($path),
                    'sha256' => hash_file('sha256', $path),
                    'notes_en' => $notesEn,
                    'notes_ar' => $notesAr,
                    'created_by' => Auth::guard('admin')->id(),
                ]);
                if ($makeCurrent) {
                    AppReleases::setCurrentAndroid($release);
                }
                if ($requireIt) {
                    $rule = AppReleases::settings()['update']['android'];
                    AppReleases::setUpdateRule('android', ['minimum_version' => $version, 'force' => $force] + $rule);
                }

                return $release;
            });
        } catch (Throwable $e) {
            report($e);
            if (isset($path) && is_file($path) && !AppRelease::where('file_name', $name)->exists()) {
                @unlink($path);
            }

            return ['success' => false, 'message' => __('admin.releases.upload_failed')];
        }

        ActivityLogger::log('app_release_uploaded', "Uploaded app version {$version} (Android)", $release, [
            'current' => $makeCurrent, 'required' => $requireIt, 'force' => $requireIt && $force,
        ]);

        return ['success' => true, 'message' => __('admin.releases.uploaded', ['version' => $version])];
    }

    /** An APK is a ZIP with AndroidManifest.xml inside. */
    private function looksLikeApk(string $path): bool
    {
        $head = @file_get_contents($path, false, null, 0, 4);
        if ($head !== "PK\x03\x04") {
            return false;
        }
        if (!class_exists(ZipArchive::class)) {
            return true; // zip extension missing on this host: the magic bytes have to do.
        }
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }
        $ok = $zip->locateName('AndroidManifest.xml') !== false;
        $zip->close();

        return $ok;
    }

    public function makeCurrent(int $id): array
    {
        try {
            $release = AppRelease::findOrFail($id);
            AppReleases::setCurrentAndroid($release);
            ActivityLogger::log('app_release_current', "Made app version {$release->version} the website download", $release);

            return ['success' => true, 'message' => __('admin.releases.now_current', ['version' => $release->version])];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }

    public function find(int $id): AppRelease
    {
        return AppRelease::findOrFail($id);
    }

    public function delete(int $id): array
    {
        try {
            $release = AppRelease::findOrFail($id);
            if (AppReleases::currentAndroid()?->id === $release->id) {
                return ['success' => false, 'message' => __('admin.releases.cannot_delete_current')];
            }
            @unlink($release->path());
            $release->delete();

            return ['success' => true, 'message' => __('admin.releases.deleted')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.delete_failed')];
        }
    }

    /** Website switch and the update rule per platform. */
    public function saveSettings(bool $showDownload, array $rules): array
    {
        try {
            $before = AppReleases::settings();
            AppReleases::setShowDownload($showDownload);
            foreach ($rules as $platform => $rule) {
                AppReleases::setUpdateRule($platform, $rule);
            }

            ActivityLogger::log('app_update_settings', 'Saved app downloads and update rules', null, [
                'old' => ['show_download' => $before['show_download'], 'update' => $before['update']],
                'new' => ['show_download' => $showDownload, 'update' => $rules],
            ], null, 'system');

            return ['success' => true, 'message' => __('admin.releases.settings_saved')];
        } catch (Throwable $e) {
            report($e);

            return ['success' => false, 'message' => __('admin.common.save_failed')];
        }
    }
}
