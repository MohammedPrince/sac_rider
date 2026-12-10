@extends('admin.layouts.app')
@section('title', $announcement ? __('admin.announcements.edit') : __('admin.announcements.new'))
@section('eyebrow', __('admin.announcements.eyebrow'))
@section('page-title', $announcement ? __('admin.announcements.edit') : __('admin.announcements.new'))
@section('content')
    <section class="panel">
        <form method="POST" action="{{ $announcement ? route('admin.announcements.update', $announcement->id) : route('admin.announcements.store') }}" class="panel-body">
            @csrf
            @if ($announcement) @method('PUT') @endif
            <div class="form-grid">
                <div class="form-group"><label for="title_en">{{ __('admin.announcements.title_en') }} *</label><input class="form-control" id="title_en" name="title_en" placeholder="{{ __('admin.placeholders.announcement_title_en') }}" dir="ltr" required maxlength="191" value="{{ old('title_en', $announcement->title_en ?? '') }}">@error('title_en')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="title_ar">{{ __('admin.announcements.title_ar') }} *</label><input class="form-control" id="title_ar" name="title_ar" placeholder="{{ __('admin.placeholders.announcement_title_ar') }}" dir="rtl" lang="ar" required maxlength="191" value="{{ old('title_ar', $announcement->title_ar ?? '') }}">@error('title_ar')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="body_en">{{ __('admin.announcements.body_en') }}</label><textarea class="form-control" id="body_en" name="body_en" placeholder="{{ __('admin.placeholders.announcement_body_en') }}" dir="ltr" maxlength="5000">{{ old('body_en', $announcement->body_en ?? '') }}</textarea></div>
                <div class="form-group"><label for="body_ar">{{ __('admin.announcements.body_ar') }}</label><textarea class="form-control" id="body_ar" name="body_ar" placeholder="{{ __('admin.placeholders.announcement_body_ar') }}" dir="rtl" lang="ar" maxlength="5000">{{ old('body_ar', $announcement->body_ar ?? '') }}</textarea></div>
                <div class="form-group"><label for="event_at">{{ __('admin.announcements.event_at') }}</label><input class="form-control" type="datetime-local" id="event_at" name="event_at" value="{{ old('event_at', $announcement?->event_at?->format('Y-m-d\TH:i')) }}">@error('event_at')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="location">{{ __('admin.announcements.location') }}</label><input class="form-control" id="location" name="location" placeholder="{{ __('admin.placeholders.location') }}" maxlength="191" value="{{ old('location', $announcement->location ?? '') }}"></div>
                <div class="form-group"><label for="group_id">{{ __('admin.announcements.audience') }}</label>
                    <select class="form-control" id="group_id" name="group_id">
                        <option value="">{{ __('admin.announcements.whole_club') }}</option>
                        @foreach ($groups as $group)<option value="{{ $group->id }}" @selected((int) old('group_id', $announcement->group_id ?? 0) === $group->id)>{{ $group->tr('name') }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="is_published">{{ __('admin.common.status') }}</label>
                    <select class="form-control" id="is_published" name="is_published">
                        <option value="0" @selected((string) old('is_published', (int) ($announcement->is_published ?? false)) === '0')>{{ __('admin.common.draft') }}</option>
                        <option value="1" @selected((string) old('is_published', (int) ($announcement->is_published ?? false)) === '1')>{{ __('admin.common.published') }}</option>
                    </select>
                </div>
            </div>
            <label class="check-row" style="display:flex;gap:10px;align-items:flex-start;margin-top:16px">
                <input type="checkbox" name="send_push" value="1" @checked(old('send_push', !$announcement)) style="margin-top:3px">
                <span><strong>{{ __('admin.announcements.send_push') }}</strong><br><small class="muted">{{ __('admin.announcements.send_push_hint') }}</small></span>
            </label>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ $announcement ? __('admin.common.save_changes') : __('admin.common.create') }}</button>
                <a href="{{ route('admin.announcements.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
            </div>
        </form>
    </section>
@endsection
