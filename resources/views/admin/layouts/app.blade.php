<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('admin.nav.dashboard')) · {{ __('admin.app.name') }}</title>
@include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/admin.css') }}">
    @stack('styles')
</head>

<body class="admin-body">
    <div class="admin-shell">
        <div class="mobile-bar">
            <strong>{{ __('admin.app.name') }}</strong>
            <button type="button" data-menu-toggle aria-expanded="false">{{ __('admin.nav.menu') }}</button>
        </div>
        @include('admin.partials.sidebar')
        <main class="admin-main">
            <div class="page-topline">
                <div>
                    <p class="eyebrow">@yield('eyebrow', __('admin.dashboard.eyebrow'))</p>
                    <h1>@yield('page-title', __('admin.dashboard.title'))</h1>
                    <p class="page-subtitle">@yield('page-description')</p>
                </div>
                <div class="page-actions">@yield('page-actions')</div>
            </div>
            @unless (\App\Support\AppSwitch::isOn())
                <div class="alert alert-danger">
                    {{ __('admin.app_control.banner') }}
                    @if (auth('admin')->user()->isSuperAdmin())
                        <a href="{{ route('admin.app-control.edit') }}"><strong>{{ __('admin.app_control.title') }}</strong></a>
                    @endif
                </div>
            @endunless
            @include('admin.partials.alerts')
            @yield('content')
            @include('admin.partials.footer')
        </main>
    </div>
    <script src="{{ asset_v('assets/admin/js/admin.js') }}" defer></script>
    @stack('scripts')
</body>

</html>
