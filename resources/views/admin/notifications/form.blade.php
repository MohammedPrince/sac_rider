@extends('admin.layouts.app')
@section('title', __('admin.notifications.new'))
@section('eyebrow', __('admin.notifications.eyebrow'))
@section('page-title', __('admin.notifications.new'))
@section('page-description', __('admin.notifications.form_description'))
@section('content')
    @php
        $audience = old('audience_type', $preselected['audience_type']);
        $pickedGroups = array_map('intval', (array) old('group_ids', $preselected['group_ids']));
        $pickedRiders = array_map('intval', (array) old('rider_ids', $preselected['rider_ids']));
    @endphp
    <form method="POST" action="{{ route('admin.notifications.store') }}" class="stack" data-confirm="{{ __('admin.notifications.confirm_send') }}" id="notification-form">
        @csrf
        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.notifications.message') }}</h2></div>
            <div class="panel-body">
                <div class="form-grid">
                    <div class="form-group"><label for="title_en">{{ __('admin.notifications.title_en') }} *</label><input class="form-control" id="title_en" name="title_en" placeholder="{{ __('admin.placeholders.notification_title_en') }}" dir="ltr" required maxlength="191" value="{{ old('title_en') }}">@error('title_en')<small class="text-danger">{{ $message }}</small>@enderror</div>
                    <div class="form-group"><label for="title_ar">{{ __('admin.notifications.title_ar') }} *</label><input class="form-control" id="title_ar" name="title_ar" placeholder="{{ __('admin.placeholders.notification_title_ar') }}" dir="rtl" lang="ar" required maxlength="191" value="{{ old('title_ar') }}">@error('title_ar')<small class="text-danger">{{ $message }}</small>@enderror</div>
                    <div class="form-group"><label for="body_en">{{ __('admin.notifications.body_en') }}</label><textarea class="form-control" id="body_en" name="body_en" placeholder="{{ __('admin.placeholders.notification_body_en') }}" dir="ltr" maxlength="2000" rows="4">{{ old('body_en') }}</textarea>@error('body_en')<small class="text-danger">{{ $message }}</small>@enderror</div>
                    <div class="form-group"><label for="body_ar">{{ __('admin.notifications.body_ar') }}</label><textarea class="form-control" id="body_ar" name="body_ar" placeholder="{{ __('admin.placeholders.notification_body_ar') }}" dir="rtl" lang="ar" maxlength="2000" rows="4">{{ old('body_ar') }}</textarea>@error('body_ar')<small class="text-danger">{{ $message }}</small>@enderror</div>
                    <div class="form-group"><label for="type">{{ __('admin.notifications.type') }}</label>
                        <select class="form-control" id="type" name="type">
                            @foreach (['general', 'training'] as $type)<option value="{{ $type }}" @selected(old('type', 'general') === $type)>{{ __('admin.notifications.types.' . $type) }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group"><label for="link_url">{{ __('admin.notifications.link_url') }}</label><input class="form-control" type="url" id="link_url" name="link_url" placeholder="{{ __('admin.placeholders.link_url') }}" dir="ltr" maxlength="500" value="{{ old('link_url') }}"><small class="hint">{{ __('admin.notifications.link_hint') }}</small>@error('link_url')<small class="text-danger">{{ $message }}</small>@enderror</div>
                </div>
                <p class="hint" style="margin:14px 0 8px">{{ __('admin.notifications.preview') }}</p>
                <div class="push-preview" aria-hidden="true">
                    <img src="{{ asset_v('assets/admin/images/logo.jpg') }}" alt="">
                    <div><strong id="preview-title">{{ old('title_ar') ?: __('admin.notifications.preview_title') }}</strong><p id="preview-body">{{ old('body_ar') }}</p></div>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.notifications.audience') }}</h2><p>{{ __('admin.notifications.audience_hint') }}</p></div></div>
            <div class="panel-body stack">
                <div class="audience-options">
                    @foreach (['approved', 'all', 'groups', 'riders'] as $option)
                        <label><input type="radio" name="audience_type" value="{{ $option }}" @checked($audience === $option)>
                            <span><strong>{{ __('admin.notifications.audience_' . $option) }}</strong><small>{{ __('admin.notifications.audience_' . $option . '_hint') }}</small></span></label>
                    @endforeach
                </div>
                @error('audience_type')<small class="text-danger">{{ $message }}</small>@enderror

                <div data-audience="groups" @if ($audience !== 'groups') hidden @endif>
                    <div class="pick-list">
                        @forelse ($groups as $group)
                            <label><input type="checkbox" name="group_ids[]" value="{{ $group->id }}" @checked(in_array($group->id, $pickedGroups, true))> {{ $group->tr('name') }} <span class="muted">({{ $group->riders_count }})</span></label>
                        @empty
                            <p class="empty">{{ __('admin.notifications.no_groups') }}</p>
                        @endforelse
                    </div>
                    @error('group_ids')<small class="text-danger">{{ $message }}</small>@enderror
                </div>

                <div data-audience="riders" @if ($audience !== 'riders') hidden @endif class="stack">
                    <p class="hint" style="margin:0">{{ __('admin.notifications.riders_with_app_hint') }}</p>
                    @if ($riders->isEmpty())
                        <p class="empty" style="padding:8px 0">{{ __('admin.notifications.no_riders_with_app') }}</p>
                    @endif
                    <input class="form-control" type="search" id="rider-filter" placeholder="{{ __('admin.placeholders.search_riders') }}" aria-label="{{ __('admin.placeholders.search_riders') }}">
                    <div class="pick-list" id="rider-list">
                        @foreach ($riders as $rider)
                            <label data-name="{{ mb_strtolower($rider->full_name) }}"><input type="checkbox" name="rider_ids[]" value="{{ $rider->id }}" @checked(in_array($rider->id, $pickedRiders, true))> {{ $rider->full_name }}
                                @if ($rider->status !== 'approved')<span class="pill pill-orange" style="font-size:11px">{{ __('admin.statuses.' . $rider->status) }}</span>@endif</label>
                        @endforeach
                    </div>
                    <small class="hint" id="rider-count"></small>
                    @error('rider_ids')<small class="text-danger">{{ $message }}</small>@enderror
                </div>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ __('admin.notifications.send') }}</button>
            <a href="{{ route('admin.notifications.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>

    <script>
        (function () {
            const form = document.getElementById('notification-form');
            const sections = form.querySelectorAll('[data-audience]');
            form.querySelectorAll('input[name="audience_type"]').forEach((radio) => radio.addEventListener('change', () => {
                sections.forEach((s) => { s.hidden = s.dataset.audience !== radio.value; });
            }));

            const filter = document.getElementById('rider-filter');
            const items = document.querySelectorAll('#rider-list label');
            const count = document.getElementById('rider-count');
            const countLabel = @json(__('admin.notifications.riders_selected'));
            const updateCount = () => { count.textContent = countLabel.replace(':count', document.querySelectorAll('#rider-list input:checked').length); };
            filter.addEventListener('input', () => {
                const q = filter.value.trim().toLowerCase();
                items.forEach((label) => { label.hidden = q !== '' && !label.dataset.name.includes(q); });
            });
            document.getElementById('rider-list').addEventListener('change', updateCount);
            updateCount();

            // Preview in the admin's language; the phone shows the rider's language.
            const lang = document.documentElement.lang === 'en' ? 'en' : 'ar';
            const title = document.getElementById('title_' + lang), body = document.getElementById('body_' + lang);
            const pTitle = document.getElementById('preview-title'), pBody = document.getElementById('preview-body');
            const fallback = pTitle.textContent;
            const render = () => { pTitle.textContent = title.value || fallback; pBody.textContent = body.value.slice(0, 240); };
            title.addEventListener('input', render); body.addEventListener('input', render); render();
        })();
    </script>
@endsection
