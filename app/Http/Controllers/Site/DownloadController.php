<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use App\Support\AppReleases;

/** /download/android: the APK chosen in the admin panel (App & downloads). Used by the landing page and the app. */
class DownloadController extends Controller
{
    public function android()
    {
        $release = AppReleases::currentAndroid();
        abort_if(!$release || !is_file($release->path()), 404);

        AppRelease::whereKey($release->id)->increment('downloads');

        return response()->download($release->path(), $release->downloadName(), [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-store',
        ]);
    }
}