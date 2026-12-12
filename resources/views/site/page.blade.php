@php
    $rtl = is_rtl();
    $lang = app()->getLocale();
    $logo = asset_v('assets/site/images/logo.jpg');
    $other = __('site.other_language_code');
    $page = __("legal.{$key}");
    // :email in the text becomes a mail link; the rest is escaped.
    $fill = fn(string $text) => str_replace(e(':email'), '<a href="mailto:' . e($email) . '" dir="ltr">' . e($email) . '</a>', e($text));
@endphp
<!DOCTYPE html>
<html lang="{{ $lang }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page['title'] }} · SAC Rider</title>
    <meta name="description" content="{{ $page['meta'] }}">
    <meta name="theme-color" content="#0B1F33">
@include('partials.favicon')
    <link rel="canonical" href="{{ route($key) }}?lang={{ $lang }}">
    <link rel="alternate" hreflang="en" href="{{ route($key) }}?lang=en">
    <link rel="alternate" hreflang="ar" href="{{ route($key) }}?lang=ar">
    <link rel="alternate" hreflang="x-default" href="{{ route($key) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset_v('assets/site/css/site.css') }}">
</head>
<body class="doc-page">
<a class="skip" href="#main">{{ __('site.skip') }}</a>

<header class="nav scrolled">
    <div class="wrap nav-inner">
        <a class="brand" href="{{ route('home', ['lang' => $lang]) }}">
            <img src="{{ $logo }}" alt="{{ __('site.club') }}" width="52" height="39">
            <span><strong>{{ __('site.app_name') }}</strong><small>{{ __('site.club') }}</small></span>
        </a>
        <nav class="doc-nav">
            @if ($pdf)
                <a class="btn btn-small" href="{{ $pdf }}" download>{{ __('legal.download_pdf') }}</a>
            @endif
            <a class="lang" href="?lang={{ $other }}" lang="{{ $other }}" hreflang="{{ $other }}">{{ __('site.other_language') }}</a>
        </nav>
    </div>
</header>

<main id="main" class="doc wrap narrow">
    <p class="doc-eyebrow">{{ __('site.app_name') }} · {{ __('site.club') }}</p>
    <h1>{{ $page['title'] }}</h1>
    <p class="doc-updated">{{ __('legal.updated', ['date' => $updated]) }}</p>
    <p class="doc-intro">{!! $fill($page['intro']) !!}</p>

    @if (count($page['sections']) > 6)
        <nav class="doc-toc" aria-label="{{ __('legal.contents') }}">
            <h2>{{ __('legal.contents') }}</h2>
            <ol>
                @foreach ($page['sections'] as $i => $section)
                    <li><a href="#s{{ $i + 1 }}">{{ preg_replace('/^\d+\.\s*/', '', $section['h']) }}</a></li>
                @endforeach
            </ol>
        </nav>
    @endif

    @foreach ($page['sections'] as $i => $section)
        <section class="doc-section" id="s{{ $i + 1 }}">
            <h2>{{ $section['h'] }}</h2>
            @foreach ($section['p'] ?? [] as $paragraph)
                <p>{!! $fill($paragraph) !!}</p>
            @endforeach
            @if (!empty($section['steps']))
                <ol class="doc-steps">
                    @foreach ($section['steps'] as $step)<li>{!! $fill($step) !!}</li>@endforeach
                </ol>
            @endif
            @if (!empty($section['li']))
                <ul>
                    @foreach ($section['li'] as $item)<li>{!! $fill($item) !!}</li>@endforeach
                </ul>
            @endif
            @if (!empty($section['note']))
                <p class="doc-note">{!! $fill($section['note']) !!}</p>
            @endif
        </section>
    @endforeach

    <p class="doc-contact">{!! $fill(':email') !!} · <a href="{{ route('home', ['lang' => $lang]) }}">sac-app.com</a></p>
</main>

<footer class="footer doc-footer">
    <div class="wrap footer-bottom">
        <span>© {{ now()->year }} {{ __('site.club') }}. {{ __('site.footer.rights') }}</span>
        <span class="doc-footer-links">
            <a href="{{ route('guide', ['lang' => $lang]) }}">{{ __('legal.guide_link') }}</a>
            <a href="{{ route('privacy', ['lang' => $lang]) }}">{{ __('legal.privacy_link') }}</a>
            <a href="{{ route('terms', ['lang' => $lang]) }}">{{ __('legal.terms_link') }}</a>
        </span>
    </div>
</footer>
</body>
</html>
