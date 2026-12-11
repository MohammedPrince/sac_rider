<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Site\VisitService;
use App\Support\AppReleases;

/** The public landing page for the SAC Rider app (English / Arabic). */
class LandingController extends Controller
{
    public function __construct(protected VisitService $visits)
    {
    }

    public function index()
    {
        // Store links: the admin's own link, the uploaded APK (Android), or SITE_*_URL from .env.
        $links = ['android_url' => AppReleases::downloadUrl('android'), 'ios_url' => AppReleases::downloadUrl('ios')] + config('site');

        return view('site.landing', [
            'visits' => $this->visits->publicCounts(),
            'links' => $links,
            // Admin > App & downloads can hide every "Get the app" link (e.g. before the first release).
            'showDownload' => AppReleases::showDownload(),
        ]);
    }
}
