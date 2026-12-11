@php
    $me = auth('admin')->user();
    $pendingRiders = \App\Models\Rider::where('status', 'pending')->count();
    $link = fn(string $route, string $pattern) => request()->routeIs($pattern) ? 'nav-link active' : 'nav-link';
@endphp
<aside class="sidebar" aria-label="{{ __('admin.nav.menu') }}">
    <a href="{{ route('admin.dashboard') }}" class="brand">
        <img src="{{ asset_v('assets/admin/images/logo.jpg') }}" alt="">
        <div>
            <strong>{{ __('admin.app.name') }}</strong>
            <span>{{ __('admin.app.club') }}</span>
        </div>
    </a>

    <nav>
        <a href="{{ route('admin.dashboard') }}" class="{{ $link('admin.dashboard', 'admin.dashboard') }}">{{ __('admin.nav.dashboard') }}</a>

        <div class="nav-section">
            <p>{{ __('admin.nav.members') }}</p>
            <a href="{{ route('admin.riders.index') }}" class="{{ $link('admin.riders.index', 'admin.riders.*') }}">
                {{ __('admin.nav.riders') }}
                @if ($pendingRiders)
                    <span class="nav-badge">{{ $pendingRiders }}</span>
                @endif
            </a>
            <a href="{{ route('admin.groups.index') }}" class="{{ $link('admin.groups.index', 'admin.groups.*') }}">{{ __('admin.nav.groups') }}</a>
        </div>

        <div class="nav-section">
            <p>{{ __('admin.nav.training') }}</p>
            <a href="{{ route('admin.workouts.index') }}" class="{{ $link('admin.workouts.index', 'admin.workouts.*') }}">{{ __('admin.nav.workouts') }}</a>
            <a href="{{ route('admin.plans.index') }}" class="{{ $link('admin.plans.index', 'admin.plans.*') }}">{{ __('admin.nav.plans') }}</a>
            <a href="{{ route('admin.reports.index') }}" class="{{ $link('admin.reports.index', 'admin.reports.*') }}">{{ __('admin.nav.reports') }}</a>
        </div>

        <div class="nav-section">
            <p>{{ __('admin.nav.club') }}</p>
            <a href="{{ route('admin.announcements.index') }}" class="{{ $link('admin.announcements.index', 'admin.announcements.*') }}">{{ __('admin.nav.announcements') }}</a>
            <a href="{{ route('admin.notifications.index') }}" class="{{ $link('admin.notifications.index', 'admin.notifications.*') }}">{{ __('admin.nav.notifications') }}</a>
        </div>

        @if ($me->isSuperAdmin())
            <div class="nav-section">
                <p>{{ __('admin.nav.system') }}</p>
                <a href="{{ route('admin.app-control.edit') }}" class="{{ $link('admin.app-control.edit', 'admin.app-control.*') }}">{{ __('admin.nav.app_control') }}</a>
                <a href="{{ route('admin.app-releases.index') }}" class="{{ $link('admin.app-releases.index', 'admin.app-releases.*') }}">{{ __('admin.nav.app_releases') }}</a>
                <a href="{{ route('admin.admins.index') }}" class="{{ $link('admin.admins.index', 'admin.admins.*') }}">{{ __('admin.nav.admins') }}</a>
                <a href="{{ route('admin.logs.index') }}" class="{{ $link('admin.logs.index', 'admin.logs.*') }}">{{ __('admin.nav.logs') }}</a>
                <a href="{{ route('admin.server-tools.index') }}" class="{{ $link('admin.server-tools.index', 'admin.server-tools.*') }}">{{ __('admin.nav.server_tools') }}</a>
            </div>
        @endif
    </nav>

    <div class="sidebar-foot">
        <div class="me">
            <span class="avatar">{{ name_initials($me->name) }}</span>
            <div>
                <strong>{{ $me->name }}</strong>
                <small>{{ __('admin.roles.' . $me->role) }}</small>
            </div>
        </div>
        <div class="lang-switch" aria-label="{{ __('admin.nav.language') }}">
            <a href="{{ lang_url('en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}" lang="en">EN</a>
            <a href="{{ lang_url('ar') }}" class="{{ app()->getLocale() === 'ar' ? 'active' : '' }}" lang="ar">عربي</a>
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="logout-btn">{{ __('admin.nav.logout') }}</button>
        </form>
    </div>
</aside>
