@php
    $rtl = is_rtl();
    $lang = app()->getLocale();
    $logo = asset_v('assets/site/images/logo.jpg');
    // Simple line icons (24 px grid) for the feature cards.
    $icons = [
        'workouts' => '<path d="M12 8v4l3 2"/><circle cx="12" cy="13" r="8"/><path d="M9 2h6"/>',
        'plans' => '<rect x="3" y="4" width="18" height="17" rx="3"/><path d="M3 9h18M8 2v4M16 2v4M8 14h3M8 17h6"/>',
        'targets' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/>',
        'power' => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
        'sensors' => '<path d="m7 7 10 10-5 5V2l5 5L7 17"/>',
        'offline' => '<path d="M12 3v12m0 0-4-4m4 4 4-4"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>',
        'language' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('site.meta_title') }}</title>
    <meta name="description" content="{{ __('site.meta_description') }}">
    {{-- Link previews (WhatsApp, Facebook, Telegram, X, LinkedIn). Image: 1200x630, under 300 KB. --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="SAC Rider">
    <meta property="og:url" content="{{ url('/') }}/?lang={{ $lang }}">
    <meta property="og:title" content="{{ __('site.meta_title') }}">
    <meta property="og:description" content="{{ __('site.meta_description') }}">
    <meta property="og:image" content="{{ asset('assets/site/images/og-image.jpg') }}">
    <meta property="og:image:secure_url" content="{{ asset('assets/site/images/og-image.jpg') }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="SAC Rider, Sudanese Amateur Cyclists Club">
    <meta property="og:locale" content="{{ $rtl ? 'ar_AR' : 'en_US' }}">
    <meta property="og:locale:alternate" content="{{ $rtl ? 'en_US' : 'ar_AR' }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ __('site.meta_title') }}">
    <meta name="twitter:description" content="{{ __('site.meta_description') }}">
    <meta name="twitter:image" content="{{ asset('assets/site/images/og-image.jpg') }}">
    <meta name="theme-color" content="#0B1F33">
@include('partials.favicon')
    {{-- Same addresses as /sitemap.xml --}}
    <link rel="canonical" href="{{ url('/') }}/?lang={{ $lang }}">
    <link rel="alternate" hreflang="en" href="{{ url('/') }}/?lang=en">
    <link rel="alternate" hreflang="ar" href="{{ url('/') }}/?lang=ar">
    <link rel="alternate" hreflang="x-default" href="{{ url('/') }}/">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset_v('assets/site/css/site.css') }}">
</head>
<body>
<a class="skip" href="#main">{{ __('site.skip') }}</a>

<header class="nav" data-nav>
    <div class="wrap nav-inner">
        <a class="brand" href="{{ route('home') }}">
            <img src="{{ $logo }}" alt="{{ __('site.club') }}" width="52" height="39">
            <span><strong>{{ __('site.app_name') }}</strong><small>{{ __('site.club') }}</small></span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-links" data-nav-toggle>
            <span class="sr-only">{{ __('site.menu') }}</span><span></span><span></span><span></span>
        </button>
        <nav id="nav-links" class="nav-links" data-nav-links>
            <a href="#features">{{ __('site.nav.features') }}</a>
            <a href="#how">{{ __('site.nav.how') }}</a>
            <a href="#coaches">{{ __('site.nav.coaches') }}</a>
            <a href="#faq">{{ __('site.nav.faq') }}</a>
            <a class="nav-fb" href="{{ $links['facebook_url'] }}" target="_blank" rel="noopener" aria-label="{{ __('site.footer.facebook') }}" title="{{ __('site.footer.facebook') }}"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.5V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.8 1.4-3.8 3.9v2.3H8v3h2.5V21z"/></svg><span class="nav-fb-text">{{ __('site.footer.facebook') }}</span></a>
            <a class="lang" href="?lang={{ __('site.other_language_code') }}" lang="{{ __('site.other_language_code') }}" hreflang="{{ __('site.other_language_code') }}">{{ __('site.other_language') }}</a>
            @if ($showDownload)
                <a class="btn btn-small" href="#download">{{ __('site.nav.download') }}</a>
            @endif
        </nav>
    </div>
</header>

<main id="main">
    {{-- Hero --}}
    <section class="hero">
        <div class="wrap hero-grid">
            <div class="hero-copy reveal">
                <p class="eyebrow">{{ __('site.hero.eyebrow') }}</p>
                <h1>{{ __('site.hero.title') }}</h1>
                <p class="lead">{{ __('site.hero.lead') }}</p>
                <div class="actions">
                    @if ($showDownload)
                        <a class="btn" href="#download">{{ __('site.hero.cta') }}</a>
                        <a class="btn btn-ghost" href="#features">{{ __('site.hero.secondary') }}</a>
                    @else
                        <a class="btn" href="#features">{{ __('site.hero.secondary') }}</a>
                    @endif
                </div>
                <ul class="badges">
                    <li>{{ __('site.hero.badge_offline') }}</li>
                    <li>{{ __('site.hero.badge_free') }}</li>
                </ul>
            </div>

            {{-- A ride screen drawn in HTML: the app's own colours and layout. --}}
            <div class="phone reveal" aria-hidden="true">
                <div class="phone-screen">
                    <div class="ph-top"><span class="dot ok"></span>{{ __('site.mock.gps') }}<span class="ph-rec"><span class="dot rec"></span>{{ __('site.mock.rec') }}</span></div>
                    <div class="ph-card">
                        <div class="ph-row"><b>{{ __('site.mock.step') }}</b><span>{{ __('site.mock.next') }}</span></div>
                        <div class="ph-clock" dir="ltr" data-countdown>7:42</div>
                        <div class="ph-row"><span>{{ __('site.mock.target') }}</span><b class="ok-text">{{ __('site.mock.in_zone') }}</b></div>
                        <div class="ph-bar"><span></span></div>
                    </div>
                    <div class="ph-tiles">
                        <div class="ph-tile"><small>{{ __('site.mock.speed') }}</small><strong dir="ltr">31.4</strong><small>{{ __('site.mock.kmh') }}</small></div>
                        <div class="ph-tile"><small>{{ __('site.mock.power') }}</small><strong class="sky" dir="ltr" data-power>142</strong><small>{{ __('site.mock.watts') }}</small></div>
                        <div class="ph-tile"><small>{{ __('site.mock.cadence') }}</small><strong dir="ltr">88</strong><small>{{ __('site.mock.rpm') }}</small></div>
                        <div class="ph-tile"><small>{{ __('site.mock.heart') }}</small><strong class="heart" dir="ltr">152</strong><small>{{ __('site.mock.bpm') }}</small></div>
                    </div>
                    <div class="ph-buttons"><span class="ph-pause"></span><span class="ph-stop"></span></div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="section">
        <div class="wrap">
            <div class="section-head reveal">
                <h2>{{ __('site.features.title') }}</h2>
                <p>{{ __('site.features.subtitle') }}</p>
            </div>
            <div class="cards">
                @foreach (__('site.features.items') as $key => [$title, $text])
                    <article class="card reveal">
                        <span class="icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$key] ?? $icons['workouts'] !!}</svg></span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how" class="section section-tint">
        <div class="wrap">
            <div class="section-head reveal"><h2>{{ __('site.how.title') }}</h2></div>
            <ol class="steps">
                @foreach (__('site.how.steps') as $i => [$title, $text])
                    <li class="step reveal">
                        <span class="step-n" dir="ltr">{{ $i + 1 }}</span>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="center reveal"><a class="btn btn-ghost" href="{{ $links['join_form_url'] }}" target="_blank" rel="noopener">{{ __('site.how.join') }}</a></p>
        </div>
    </section>

    {{-- For coaches --}}
    <section id="coaches" class="section">
        <div class="wrap split">
            <div class="reveal">
                <p class="eyebrow">{{ __('site.coaches.eyebrow') }}</p>
                <h2>{{ __('site.coaches.title') }}</h2>
                <p class="lead">{{ __('site.coaches.lead') }}</p>
            </div>
            <ul class="checks reveal">
                @foreach (__('site.coaches.items') as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Download (hidden from Admin > App & downloads) --}}
    @if ($showDownload)
    <section id="download" class="section download">
        <div class="wrap download-inner reveal">
            <img class="download-logo" src="{{ $logo }}" alt="" width="120" height="90">
            <h2>{{ __('site.download.title') }}</h2>
            <p class="lead">{{ __('site.download.lead') }}</p>
            <div class="stores">
                @foreach (['android' => 'android_url', 'ios' => 'ios_url'] as $store => $key)
                    @if (!empty($links[$key]))
                        @if ($store === 'android' && $links[$key] === route('download.android'))
                            {{-- The APK uploaded in the admin panel, not a store page. --}}
                            <a class="store" href="{{ $links[$key] }}" download><small>{{ __('site.download.download_for') }}</small><strong>{{ __('site.download.android_apk') }}</strong></a>
                        @else
                            <a class="store" href="{{ $links[$key] }}" target="_blank" rel="noopener"><small>{{ __('site.download.get_on') }}</small><strong>{{ __('site.download.' . $store) }}</strong></a>
                        @endif
                    @else
                        <span class="store store-soon" aria-disabled="true"><small>{{ __('site.download.coming_soon') }}</small><strong>{{ __('site.download.' . $store) }}</strong></span>
                    @endif
                @endforeach
            </div>
            <p class="join-line">{{ __('site.download.not_member') }} <a href="{{ $links['join_form_url'] }}" target="_blank" rel="noopener">{{ __('site.download.join') }}</a></p>
        </div>
    </section>
    @endif

    {{-- FAQ --}}
    <section id="faq" class="section">
        <div class="wrap narrow">
            <div class="section-head reveal"><h2>{{ __('site.faq.title') }}</h2></div>
            @foreach (__('site.faq.items') as [$q, $a])
                <details class="faq reveal">
                    <summary>{{ $q }}</summary>
                    <p>{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>
</main>

<footer class="footer">
    <div class="wrap footer-grid">
        <div>
            <a class="brand brand-footer" href="{{ route('home') }}">
                <img src="{{ $logo }}" alt="{{ __('site.club') }}" width="52" height="39">
                <span><strong>{{ __('site.app_name') }}</strong><small>{{ __('site.club') }}</small></span>
            </a>
            <p>{{ __('site.footer.about') }}</p>
        </div>
        <nav class="footer-links">
            <a href="{{ $links['club_url'] }}" target="_blank" rel="noopener">{{ __('site.footer.club_site') }}</a>
            <a class="fb" href="{{ $links['facebook_url'] }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-7.5h2.5l.4-3h-2.9V8.6c0-.9.3-1.5 1.5-1.5h1.5V4.4c-.3 0-1.2-.1-2.2-.1-2.2 0-3.8 1.4-3.8 3.9v2.3H8v3h2.5V21z"/></svg>{{ __('site.footer.facebook') }}</a>
            <a href="{{ $links['join_form_url'] }}" target="_blank" rel="noopener">{{ __('site.footer.join') }}</a>
            <a href="{{ route('guide', ['lang' => $lang]) }}">{{ __('legal.guide_link') }}</a>
            <a href="{{ route('privacy', ['lang' => $lang]) }}">{{ __('legal.privacy_link') }}</a>
            <a href="{{ route('terms', ['lang' => $lang]) }}">{{ __('legal.terms_link') }}</a>
            <a href="?lang={{ __('site.other_language_code') }}" lang="{{ __('site.other_language_code') }}">{{ __('site.other_language') }}</a>
        </nav>
        <div class="counter" aria-label="{{ __('site.footer.visitors_today') }}">
            <div><strong dir="ltr">{{ number_format($visits['today']) }}</strong><small>{{ __('site.footer.visitors_today') }}</small></div>
            <div><strong dir="ltr">{{ number_format($visits['total']) }}</strong><small>{{ __('site.footer.total_visits') }}</small></div>
        </div>
    </div>
    <div class="wrap footer-bottom">
        <span>© {{ now()->year }} {{ __('site.club') }}. {{ __('site.footer.rights') }}</span>
    </div>
</footer>

<script src="{{ asset_v('assets/site/js/site.js') }}" defer></script>
</body>
</html>
