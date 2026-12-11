@extends('admin.layouts.app')
@section('title', __('admin.riders.edit_title'))
@section('eyebrow', __('admin.riders.eyebrow'))
@section('page-title', __('admin.riders.edit_title'))
@section('page-description', $rider->full_name)
@section('content')
    @php $selectedGroups = old('group_ids', $rider->groups->pluck('id')->all()); @endphp
    <form method="POST" action="{{ route('admin.riders.update', $rider->id) }}" class="stack">
        @csrf
        @method('PUT')
        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.riders.profile') }}</h2></div>
            <div class="panel-body form-grid">
                <div class="form-group"><label for="full_name">{{ __('admin.riders.name') }} *</label><input class="form-control" id="full_name" name="full_name" placeholder="{{ __('admin.placeholders.person_name') }}" required maxlength="150" value="{{ old('full_name', $rider->full_name) }}">@error('full_name')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="phone">{{ __('admin.riders.phone') }} *</label><input class="form-control" id="phone" name="phone" placeholder="{{ __('admin.placeholders.phone') }}" required maxlength="20" dir="ltr" inputmode="tel" value="{{ old('phone', $rider->phone) }}">@error('phone')<small class="text-danger">{{ $message }}</small>@enderror<small class="text-muted">{{ __('admin.riders.phone_hint') }}</small></div>
                <div class="form-group"><label for="email">{{ __('admin.riders.email') }}</label><input class="form-control" type="email" id="email" name="email" placeholder="{{ __('admin.placeholders.email') }}" dir="ltr" value="{{ old('email', $rider->email) }}">@error('email')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="password">{{ __('admin.riders.app_password') }}</label><input class="form-control" type="password" id="password" name="password" dir="ltr" minlength="8" autocomplete="new-password" placeholder="{{ $rider->password ? __('admin.riders.app_password_keep') : __('admin.riders.app_password_none') }}">@error('password')<small class="text-danger">{{ $message }}</small>@enderror<small class="text-muted">{{ __('admin.riders.app_password_hint') }}</small></div>
                <div class="form-group"><label for="password_confirmation">{{ __('admin.riders.app_password_confirm') }}</label><input class="form-control" type="password" id="password_confirmation" name="password_confirmation" placeholder="{{ __('admin.placeholders.password_confirm') }}" dir="ltr" minlength="8" autocomplete="new-password"></div>
                <div class="form-group"><label for="city">{{ __('admin.riders.city') }}</label><input class="form-control" id="city" name="city" list="city-options" placeholder="{{ __('admin.placeholders.city') }}" maxlength="100" value="{{ old('city', $rider->city) }}"><datalist id="city-options">@foreach (\App\Support\Baserow\RegistrationForm::CITY_NAMES as $cityName)<option value="{{ $cityName }}">@endforeach</datalist></div>
                <div class="form-group"><label for="gender">{{ __('admin.riders.gender') }}</label>
                    <select class="form-control" id="gender" name="gender">
                        <option value="">—</option>
                        @foreach (['male', 'female'] as $g)<option value="{{ $g }}" @selected(old('gender', $rider->gender) === $g)>{{ __('admin.riders.' . $g) }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="birth_date">{{ __('admin.riders.birth_date') }}</label><input class="form-control" type="date" id="birth_date" name="birth_date" value="{{ old('birth_date', $rider->birth_date?->format('Y-m-d')) }}">@error('birth_date')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="language">{{ __('admin.riders.language') }}</label>
                    <select class="form-control" id="language" name="language">
                        <option value="ar" @selected(old('language', $rider->language) === 'ar')>{{ __('admin.common.arabic') }}</option>
                        <option value="en" @selected(old('language', $rider->language) === 'en')>{{ __('admin.common.english') }}</option>
                    </select>
                </div>
                <div class="form-group"><label for="group_ids">{{ __('admin.riders.groups') }}</label>
                    <select class="form-control" id="group_ids" name="group_ids[]" multiple style="height:120px">
                        @foreach ($groups as $group)<option value="{{ $group->id }}" @selected(in_array($group->id, $selectedGroups))>{{ $group->tr('name') }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group full"><label for="admin_note">{{ __('admin.riders.note') }}</label><textarea class="form-control" id="admin_note" name="admin_note" maxlength="2000" placeholder="{{ __('admin.riders.note_placeholder') }}">{{ old('admin_note', $rider->admin_note) }}</textarea></div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.riders.training_profile') }}</h2><p>{{ __('admin.riders.zones_hint') }}</p></div></div>
            <div class="panel-body form-grid">
                <div class="form-group"><label for="weight_kg">{{ __('admin.riders.weight') }}</label><input class="form-control" type="number" step="0.1" min="25" max="200" id="weight_kg" name="weight_kg" placeholder="{{ __('admin.placeholders.weight') }}" dir="ltr" value="{{ old('weight_kg', $rider->weight_kg) }}">@error('weight_kg')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="bike_type">{{ __('admin.riders.bike') }}</label>
                    <select class="form-control" id="bike_type" name="bike_type">
                        @foreach (\App\Models\Rider::BIKE_TYPES as $bike)<option value="{{ $bike }}" @selected(old('bike_type', $rider->bike_type) === $bike)>{{ __('admin.bikes.' . $bike) }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="ftp_watts">{{ __('admin.riders.ftp') }}</label><input class="form-control" type="number" min="50" max="600" id="ftp_watts" name="ftp_watts" placeholder="{{ __('admin.placeholders.ftp') }}" dir="ltr" value="{{ old('ftp_watts', $rider->ftp_watts) }}">@error('ftp_watts')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="threshold_hr">{{ __('admin.riders.threshold_hr') }}</label><input class="form-control" type="number" min="90" max="220" id="threshold_hr" name="threshold_hr" placeholder="{{ __('admin.placeholders.threshold_hr') }}" dir="ltr" value="{{ old('threshold_hr', $rider->threshold_hr) }}">@error('threshold_hr')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="max_hr">{{ __('admin.riders.max_hr') }}</label><input class="form-control" type="number" min="100" max="230" id="max_hr" name="max_hr" placeholder="{{ __('admin.placeholders.max_hr') }}" dir="ltr" value="{{ old('max_hr', $rider->max_hr) }}">@error('max_hr')<small class="text-danger">{{ $message }}</small>@enderror</div>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ __('admin.common.save_changes') }}</button>
            <a href="{{ route('admin.riders.show', $rider->id) }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
@endsection
