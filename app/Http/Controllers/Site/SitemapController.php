<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * /sitemap.xml for search engines: the public pages only, each in English and Arabic.
 * The admin panel is never listed (its address is not made public; its pages are noindex).
 */
class SitemapController extends Controller
{
    /** Public pages: route name => change frequency and priority. Add new public pages here. */
    private const PAGES = [
        'home' => ['changefreq' => 'weekly', 'priority' => '1.0'],
        'guide' => ['changefreq' => 'monthly', 'priority' => '0.6'],
        'privacy' => ['changefreq' => 'yearly', 'priority' => '0.3'],
        'terms' => ['changefreq' => 'yearly', 'priority' => '0.3'],
    ];

    public function index(): Response
    {
        $pages = [];
        foreach (self::PAGES as $route => $meta) {
            // The site root is written with its slash: https://sac-app.com/?lang=en
            $base = route($route) === url('/') ? url('/') . '/' : route($route);
            $alternates = [
                'en' => $base . '?lang=en',
                'ar' => $base . '?lang=ar',
                'x-default' => $base,
            ];
            foreach (['en', 'ar'] as $lang) {
                $pages[] = ['loc' => $alternates[$lang], 'alternates' => $alternates] + $meta;
            }
        }

        return response()
            ->view('site.sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
