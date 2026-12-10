<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Site\VisitService;

/** The public landing page for the SAC Rider app (English / Arabic). */
class LandingController extends Controller
{
    public function __construct(protected VisitService $visits)
    {
    }

    public function index()
    {
        return view('site.landing', [
            'visits' => $this->visits->publicCounts(),
            'links' => config('site'),
        ]);
    }
}
