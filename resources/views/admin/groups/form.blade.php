@extends('admin.layouts.app')
@section('title', $group ? __('admin.groups.edit') : __('admin.groups.new'))
@section('eyebrow', __('admin.groups.eyebrow'))
@section('page-title', $group ? __('admin.groups.edit') : __('admin.groups.new'))
@section('content')
    @php $selected = old('rider_ids', $group ? $group->riders->pluck('id')->all() : []); @endphp
    <section class="panel">
        <form method="POST" action="{{ $group ? route('admin.groups.update', $group->id) : route('admin.groups.store') }}" class="panel-body">
            @csrf
            @if ($group) @method('PUT') @endif
            <div class="form-grid">
                <div class="form-group"><label for="name_en">{{ __('admin.groups.name_en') }} *</label><input class="form-control" id="name_en" name="name_en" placeholder="{{ __('admin.placeholders.group_name_en') }}" dir="ltr" required maxlength="150" value="{{ old('name_en', $group->name_en ?? '') }}">@error('name_en')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="name_ar">{{ __('admin.groups.name_ar') }} *</label><input class="form-control" id="name_ar" name="name_ar" placeholder="{{ __('admin.placeholders.group_name_ar') }}" dir="rtl" lang="ar" required maxlength="150" value="{{ old('name_ar', $group->name_ar ?? '') }}">@error('name_ar')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="coach_id">{{ __('admin.groups.coach') }}</label>
                    <select class="form-control" id="coach_id" name="coach_id">
                        <option value="">—</option>
                        @foreach ($coaches as $coach)<option value="{{ $coach->id }}" @selected((int) old('coach_id', $group->coach_id ?? 0) === $coach->id)>{{ $coach->name }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="is_active">{{ __('admin.common.status') }}</label>
                    <select class="form-control" id="is_active" name="is_active">
                        <option value="1" @selected((string) old('is_active', (int) ($group->is_active ?? true)) === '1')>{{ __('admin.common.active') }}</option>
                        <option value="0" @selected((string) old('is_active', (int) ($group->is_active ?? true)) === '0')>{{ __('admin.common.inactive') }}</option>
                    </select>
                </div>
                <div class="form-group full"><label for="description">{{ __('admin.groups.desc') }}</label><textarea class="form-control" id="description" name="description" placeholder="{{ __('admin.placeholders.group_desc') }}" maxlength="2000">{{ old('description', $group->description ?? '') }}</textarea></div>
                <div class="form-group full"><label for="rider_ids">{{ __('admin.groups.riders') }}</label>
                    <select class="form-control" id="rider_ids" name="rider_ids[]" multiple>
                        @foreach ($riders as $rider)<option value="{{ $rider->id }}" @selected(in_array($rider->id, $selected))>{{ $rider->full_name }} · {{ $rider->phone }}</option>@endforeach
                    </select>
                    <small class="hint">{{ __('admin.groups.riders_hint') }}</small>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ $group ? __('admin.common.save_changes') : __('admin.common.create') }}</button>
                <a href="{{ route('admin.groups.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
            </div>
        </form>
    </section>
@endsection
