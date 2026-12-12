@extends('admin.layouts.app')
@section('title', __('admin.releases.title'))
@section('eyebrow', __('admin.releases.eyebrow'))
@section('page-title', __('admin.releases.title'))
@section('page-description', __('admin.releases.description'))
@section('page-actions')
    <a href="{{ route('home') }}#download" target="_blank" rel="noopener" class="btn btn-secondary">{{ __('admin.releases.open_site') }}</a>
@endsection
@section('content')
    @php
        $err = fn(string $f) => $errors->has($f) ? '<small class="text-danger">' . e($errors->first($f)) . '</small>' : '';
        $maxBytes = \App\Http\Controllers\Admin\AppReleaseController::MAX_KB * 1024;
        $limit = $phpLimit ? min($phpLimit, $maxBytes) : $maxBytes;
    @endphp

    {{-- Website + update rules --}}
    <form method="POST" action="{{ route('admin.app-releases.settings') }}" class="stack">
        @csrf
        @method('PUT')
        <section class="panel">
            <div class="panel-heading">
                <div><h2>{{ __('admin.releases.website') }}</h2><p>{{ __('admin.releases.website_hint') }}</p></div>
                <span class="pill {{ $settings['show_download'] ? 'pill-green' : 'pill-red' }}">{{ $settings['show_download'] ? __('admin.releases.shown') : __('admin.releases.hidden') }}</span>
            </div>
            <div class="panel-body stack">
                @php $show = old('show_download', $settings['show_download'] ? '1' : '0') === '1'; @endphp
                <div class="form-group" style="margin:0">
                    <label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="radio" name="show_download" value="1" @checked($show)> {{ __('admin.releases.show_links') }}</label>
                    <label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="radio" name="show_download" value="0" @checked(!$show)> {{ __('admin.releases.hide_links') }}</label>
                </div>
                <p class="hint" style="margin:0">
                    @if ($current)
                        {{ __('admin.releases.android_serves', ['version' => $current->version]) }}
                        <code dir="ltr">{{ route('download.android') }}</code>
                    @elseif (config('site.android_url'))
                        {{ __('admin.releases.android_store') }}
                    @else
                        {{ __('admin.releases.android_none') }}
                    @endif
                </p>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.releases.update_rules') }}</h2><p>{{ __('admin.releases.update_rules_hint') }}</p></div></div>
            <div class="panel-body grid-2">
                @foreach (\App\Support\AppReleases::PLATFORMS as $p)
                    @php $rule = $settings['update'][$p]; @endphp
                    <div class="stack" style="gap:10px">
                        <h3 style="margin:0">{{ __('admin.releases.platforms.' . $p) }}
                            @if ($rule['minimum_version'])
                                <span class="pill {{ $rule['force'] ? 'pill-red' : 'pill-orange' }}">{{ $rule['force'] ? __('admin.releases.forced') : __('admin.releases.optional') }}</span>
                            @else
                                <span class="pill">{{ __('admin.releases.no_rule') }}</span>
                            @endif
                        </h3>
                        <div class="form-group" style="margin:0"><label for="{{ $p }}_min">{{ __('admin.releases.minimum_version') }}</label>
                            <input class="form-control" id="{{ $p }}_min" name="{{ $p }}[minimum_version]" dir="ltr" maxlength="20" placeholder="{{ __('admin.releases.version_placeholder') }}" value="{{ old("$p.minimum_version", $rule['minimum_version']) }}">
                            {!! $err("$p.minimum_version") !!}<small class="text-muted">{{ __('admin.releases.minimum_hint') }}</small>
                        </div>
                        <label style="display:flex;gap:8px;align-items:center;font-weight:500">
                            <input type="hidden" name="{{ $p }}[force]" value="0">
                            <input type="checkbox" name="{{ $p }}[force]" value="1" @checked(old("$p.force", $rule['force']))> {{ __('admin.releases.force') }}
                        </label>
                        <div class="form-group" style="margin:0"><label for="{{ $p }}_url">{{ __('admin.releases.url') }}</label>
                            <input class="form-control" id="{{ $p }}_url" name="{{ $p }}[url]" type="url" dir="ltr" maxlength="500" placeholder="{{ $p === 'android' ? __('admin.releases.url_placeholder_android') : 'https://apps.apple.com/…' }}" value="{{ old("$p.url", $rule['url']) }}">
                            {!! $err("$p.url") !!}<small class="text-muted">{{ $p === 'android' ? __('admin.releases.url_hint_android') : __('admin.releases.url_hint_ios') }}</small>
                        </div>
                        <div class="form-group" style="margin:0"><label for="{{ $p }}_men">{{ __('admin.releases.message_en') }}</label>
                            <textarea class="form-control" id="{{ $p }}_men" name="{{ $p }}[message_en]" dir="ltr" maxlength="500" rows="2" >{{ old("$p.message_en", $rule['message_en'] ?: __($rule['force'] ? 'api.update.force' : 'api.update.optional', [], 'en')) }}</textarea>
                        </div>
                        <div class="form-group" style="margin:0"><label for="{{ $p }}_mar">{{ __('admin.releases.message_ar') }}</label>
                            <textarea class="form-control" id="{{ $p }}_mar" name="{{ $p }}[message_ar]" dir="rtl" maxlength="500" rows="2" >{{ old("$p.message_ar", $rule['message_ar'] ?: __($rule['force'] ? 'api.update.force' : 'api.update.optional', [], 'ar')) }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ __('admin.common.save_changes') }}</button>
        </div>
    </form>

    {{-- Upload --}}
    <section class="panel" id="upload">
        <div class="panel-heading"><div><h2>{{ __('admin.releases.upload_title') }}</h2><p>{{ __('admin.releases.upload_hint', ['max' => format_bytes($limit)]) }}</p></div></div>
        <form method="POST" action="{{ route('admin.app-releases.store') }}" enctype="multipart/form-data" class="panel-body stack">
            @csrf
            <div class="form-grid">
                <div class="form-group"><label for="apk">{{ __('admin.releases.apk_file') }} *</label>
                    <input class="form-control" type="file" id="apk" name="apk" accept=".apk,application/vnd.android.package-archive" required data-max-bytes="{{ $limit }}" data-too-big="{{ __('admin.releases.too_big', ['max' => format_bytes($limit)]) }}">
                    {!! $err('apk') !!}
                </div>
                <div class="form-group"><label for="version">{{ __('admin.releases.version') }} *</label>
                    <input class="form-control" id="version" name="version" required dir="ltr" maxlength="20" placeholder="{{ __('admin.releases.version_placeholder') }}" value="{{ old('version') }}">
                    {!! $err('version') !!}<small class="text-muted">{{ __('admin.releases.version_hint') }}</small>
                </div>
                <div class="form-group"><label for="notes_en">{{ __('admin.releases.notes_en') }}</label>
                    <textarea class="form-control" id="notes_en" name="notes_en" dir="ltr" maxlength="1000" rows="2" placeholder="{{ __('admin.placeholders.release_notes_en') }}">{{ old('notes_en') }}</textarea>
                </div>
                <div class="form-group"><label for="notes_ar">{{ __('admin.releases.notes_ar') }}</label>
                    <textarea class="form-control" id="notes_ar" name="notes_ar" dir="rtl" maxlength="1000" rows="2" placeholder="{{ __('admin.placeholders.release_notes_ar') }}">{{ old('notes_ar') }}</textarea>
                </div>
            </div>
            <label style="display:flex;gap:8px;align-items:center;font-weight:500">
                <input type="hidden" name="make_current" value="0"><input type="checkbox" name="make_current" value="1" @checked(old('make_current', '1') === '1')> {{ __('admin.releases.make_current') }}
            </label>
            <label style="display:flex;gap:8px;align-items:center;font-weight:500">
                <input type="hidden" name="require_update" value="0"><input type="checkbox" name="require_update" value="1" @checked(old('require_update') === '1')> {{ __('admin.releases.require_update') }}
            </label>
            <label style="display:flex;gap:8px;align-items:center;font-weight:500;margin-inline-start:24px">
                <input type="hidden" name="force" value="0"><input type="checkbox" name="force" value="1" @checked(old('force') === '1')> {{ __('admin.releases.force_short') }}
            </label>
            <div><button type="submit" class="btn btn-primary" data-uploading="{{ __('admin.releases.uploading') }}">{{ __('admin.releases.upload') }}</button></div>
        </form>
    </section>

    {{-- Uploaded versions --}}
    <section class="panel">
        <div class="panel-heading"><h2>{{ __('admin.releases.list_title') }}</h2><span class="pill pill-blue">{{ $releases->count() }}</span></div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr>
                    <th>{{ __('admin.releases.version') }}</th><th>{{ __('admin.releases.uploaded_at') }}</th><th>{{ __('admin.server.size') }}</th>
                    <th>{{ __('admin.releases.downloads') }}</th><th>SHA-256</th><th></th>
                </tr></thead>
                <tbody>
                    @forelse ($releases as $release)
                        @php $isCurrent = $current?->id === $release->id; @endphp
                        <tr>
                            <td dir="ltr"><strong>{{ $release->version }}</strong>
                                @if ($isCurrent)<span class="pill pill-green">{{ __('admin.releases.current') }}</span>@endif
                                @if ($release->notes_en || $release->notes_ar)<br><small class="muted" dir="auto">{{ $release->tr('notes') }}</small>@endif
                            </td>
                            <td class="muted">{{ $release->created_at->format('Y-m-d H:i') }}@if ($release->creator) · {{ $release->creator->name }}@endif</td>
                            <td dir="ltr">{{ format_bytes($release->size) }}</td>
                            <td dir="ltr">{{ number_format($release->downloads) }}</td>
                            <td dir="ltr"><code class="muted" title="{{ $release->sha256 }}">{{ substr($release->sha256, 0, 12) }}…</code></td>
                            <td style="display:flex;gap:6px;justify-content:flex-end;flex-wrap:wrap">
                                @unless ($isCurrent)
                                    <form method="POST" action="{{ route('admin.app-releases.current', $release->id) }}" data-confirm="{{ __('admin.releases.confirm_current', ['version' => $release->version]) }}">
                                        @csrf<button type="submit" class="btn btn-secondary btn-sm">{{ __('admin.releases.make_current_short') }}</button>
                                    </form>
                                @endunless
                                <a class="btn btn-secondary btn-sm" href="{{ route('admin.app-releases.download', $release->id) }}">{{ __('admin.server.download') }}</a>
                                @unless ($isCurrent)
                                    <form method="POST" action="{{ route('admin.app-releases.destroy', $release->id) }}" data-confirm="{{ __('admin.common.confirm_delete') }}">
                                        @csrf @method('DELETE')<button type="submit" class="btn btn-danger btn-sm">{{ __('admin.common.delete') }}</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">{{ __('admin.releases.none') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
(function () {
    var input = document.getElementById('apk');
    if (!input) return;
    var form = input.form, button = form.querySelector('[data-uploading]');
    input.addEventListener('change', function () {
        var f = input.files[0], max = parseInt(input.dataset.maxBytes, 10);
        input.setCustomValidity(f && max && f.size > max ? input.dataset.tooBig : '');
        input.reportValidity();
    });
    form.addEventListener('submit', function () { button.disabled = true; button.textContent = button.dataset.uploading; });
})();
</script>
@endpush
