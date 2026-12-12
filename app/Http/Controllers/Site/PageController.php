<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

/**
 * Privacy policy, terms of use and the rider guide (English / Arabic, ?lang=). The text lives in lang/{en,ar}/legal.php;
 * the guide is also offered as PDFs in public/assets/site/docs (printed from /guide, see CLAUDE.md).
 */
class PageController extends Controller
{
    /** The date shown at the top of every page; change it when the text changes. */
    public const UPDATED = '2026-12-12';

    public function privacy()
    {
        return $this->page('privacy');
    }

    public function terms()
    {
        return $this->page('terms');
    }

    public function guide()
    {
        return $this->page('guide');
    }

    private function page(string $key)
    {
        $lang = app()->getLocale() === 'ar' ? 'ar' : 'en';
        $pdf = "assets/site/docs/sac-rider-guide-{$lang}.pdf";

        return view('site.page', [
            'key' => $key,
            'email' => config('site.contact_email'),
            'updated' => \Illuminate\Support\Carbon::parse(self::UPDATED)->locale($lang)->translatedFormat('j F Y'),
            'pdf' => $key === 'guide' && is_file(public_path($pdf)) ? asset($pdf) : null,
        ]);
    }
}
