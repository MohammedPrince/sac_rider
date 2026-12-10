<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ is_rtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('admin.auth.title') }} · {{ __('admin.app.name') }}</title>
@include('partials.favicon')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset_v('assets/admin/css/admin.css') }}">
</head>
<body>
    <div class="login-page">
        <section class="login-side">
            <div class="login-brand">
                <img src="{{ asset_v('assets/admin/images/logo.jpg') }}" alt="{{ __('admin.app.club') }}">
                <p class="eyebrow" style="color:#9FD4F5;margin-top:24px">{{ __('admin.auth.portal') }}</p>
                <h1>{{ __('admin.app.club') }}</h1>
                <p>{{ __('admin.auth.portal_text') }}</p>
            </div>
            <p class="login-note">{{ __('admin.auth.secure') }}</p>
        </section>

        <section class="login-form-wrap">
            <form method="POST" action="{{ route('admin.login.submit') }}" class="login-card">
                @csrf
                <div style="display:flex;justify-content:flex-end" class="lang-switch">
                    <a href="{{ lang_url('en') }}" class="btn btn-sm {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-secondary' }}" lang="en">EN</a>
                    <a href="{{ lang_url('ar') }}" class="btn btn-sm {{ app()->getLocale() === 'ar' ? 'btn-primary' : 'btn-secondary' }}" lang="ar">عربي</a>
                </div>
                <h2 style="font-size:26px">{{ __('admin.auth.title') }}</h2>

                @error('login')
                    <div class="alert alert-danger" role="alert">{{ $message }}</div>
                @enderror

                <div class="form-group">
                    <label for="username">{{ __('admin.auth.username') }}</label>
                    <input class="form-control @error('username') is-invalid @enderror" id="username" name="username" placeholder="{{ __('admin.placeholders.username') }}" value="{{ old('username') }}" required autofocus autocomplete="username" dir="ltr">
                    @error('username')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
                <div class="form-group">
                    <label for="password">{{ __('admin.auth.password') }}</label>
                    <input class="form-control" type="password" id="password" name="password" placeholder="{{ __('admin.placeholders.password') }}" required autocomplete="current-password" dir="ltr">
                </div>
                <label class="check"><input type="checkbox" name="remember" value="1"> {{ __('admin.auth.remember') }}</label>
                <button type="submit" class="btn btn-primary" style="height:48px">{{ __('admin.auth.submit') }}</button>
            </form>
        </section>
    </div>
</body>
</html>
