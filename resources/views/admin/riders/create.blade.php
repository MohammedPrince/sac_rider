@extends('admin.layouts.app')
@section('title', __('admin.riders.add_title'))
@section('eyebrow', __('admin.riders.eyebrow'))
@section('page-title', __('admin.riders.add_title'))
@section('page-description', __('admin.riders.add_description'))
@section('content')
    @php
        $selectedGroups = old('group_ids', []);
        $err = fn($f) => $errors->has($f) ? '<small class="text-danger">' . e($errors->first($f)) . '</small>' : '';
    @endphp
    <form method="POST" action="{{ route('admin.riders.store') }}" enctype="multipart/form-data" class="stack">
        @csrf
        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.riders.profile') }}</h2><p>{{ __('admin.riders.add_profile_hint') }}</p></div></div>
            <div class="panel-body form-grid">
                <div class="form-group"><label for="full_name">{{ __('admin.riders.name') }} *</label><input class="form-control" id="full_name" name="full_name" placeholder="{{ __('admin.placeholders.person_name') }}" required maxlength="150" value="{{ old('full_name') }}">{!! $err('full_name') !!}</div>
                <div class="form-group"><label for="phone">{{ __('admin.riders.phone') }} *</label><input class="form-control" id="phone" name="phone" placeholder="+2499XXXXXXXX" required maxlength="13" dir="ltr" pattern="\+249[19][0-9]{8}" value="{{ old('phone') }}">{!! $err('phone') !!}<small class="text-muted">{{ __('admin.riders.phone_hint') }}</small></div>
                <div class="form-group"><label for="email">{{ __('admin.riders.email') }}</label><input class="form-control" type="email" id="email" name="email" placeholder="{{ __('admin.placeholders.email') }}" dir="ltr" value="{{ old('email') }}">{!! $err('email') !!}<small class="text-muted">{{ __('admin.riders.email_hint') }}</small></div>
                <div class="form-group"><label for="birth_date">{{ __('admin.riders.birth_date') }} *</label><input class="form-control" type="date" id="birth_date" name="birth_date" required max="{{ now()->subDay()->format('Y-m-d') }}" value="{{ old('birth_date') }}">{!! $err('birth_date') !!}</div>
                <div class="form-group"><label for="city">{{ __('admin.riders.city') }} *</label>
                    <select class="form-control" id="city" name="city" required>
                        <option value="">—</option>
                        @foreach (array_keys(\App\Support\Baserow\RegistrationForm::CITIES) as $c)<option value="{{ $c }}" @selected(old('city') === $c)>{{ __('admin.riders.cities.' . $c) }}</option>@endforeach
                    </select>{!! $err('city') !!}
                </div>
                <div class="form-group"><label for="gender">{{ __('admin.riders.gender') }}</label>
                    <select class="form-control" id="gender" name="gender">
                        <option value="">—</option>
                        @foreach (['male', 'female'] as $g)<option value="{{ $g }}" @selected(old('gender') === $g)>{{ __('admin.riders.' . $g) }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="language">{{ __('admin.riders.language') }}</label>
                    <select class="form-control" id="language" name="language">
                        <option value="ar" @selected(old('language', 'ar') === 'ar')>{{ __('admin.common.arabic') }}</option>
                        <option value="en" @selected(old('language') === 'en')>{{ __('admin.common.english') }}</option>
                    </select>
                </div>
                <div class="form-group"><label for="status">{{ __('admin.common.status') }}</label>
                    <select class="form-control" id="status" name="status">
                        @foreach (['approved', 'pending'] as $s)<option value="{{ $s }}" @selected(old('status', 'approved') === $s)>{{ __('admin.statuses.' . $s) }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="group_ids">{{ __('admin.riders.groups') }}</label>
                    <select class="form-control" id="group_ids" name="group_ids[]" multiple style="height:120px">
                        @foreach ($groups as $group)<option value="{{ $group->id }}" @selected(in_array($group->id, $selectedGroups))>{{ $group->tr('name') }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group full"><label for="admin_note">{{ __('admin.riders.note') }}</label><textarea class="form-control" id="admin_note" name="admin_note" maxlength="2000" placeholder="{{ __('admin.riders.note_placeholder') }}">{{ old('admin_note') }}</textarea></div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.riders.registration') }}</h2><p>{{ __('admin.riders.registration_hint') }}</p></div></div>
            <div class="panel-body form-grid">
                <div class="form-group"><label for="skill_level">{{ __('admin.riders.skill_level') }} *</label>
                    <select class="form-control" id="skill_level" name="skill_level" required>
                        <option value="">—</option>
                        @foreach (array_keys(\App\Support\Baserow\RegistrationForm::SKILLS) as $s)<option value="{{ $s }}" @selected(old('skill_level') === $s)>{{ __('admin.riders.skills.' . $s) }}</option>@endforeach
                    </select>{!! $err('skill_level') !!}
                </div>
                <div class="form-group"><label for="blood_type">{{ __('admin.riders.blood_type') }} *</label>
                    <select class="form-control" id="blood_type" name="blood_type" required dir="ltr">
                        <option value="">—</option>
                        @foreach (array_keys(\App\Support\Baserow\RegistrationForm::BLOOD_TYPES) as $b)<option value="{{ $b }}" @selected(old('blood_type') === $b)>{{ $b }}</option>@endforeach
                    </select>{!! $err('blood_type') !!}
                </div>
                <div class="form-group"><label for="emergency_name">{{ __('admin.riders.emergency_name') }} *</label><input class="form-control" id="emergency_name" name="emergency_name" required maxlength="150" placeholder="{{ __('admin.placeholders.person_name') }}" value="{{ old('emergency_name') }}">{!! $err('emergency_name') !!}</div>
                <div class="form-group"><label for="emergency_phone">{{ __('admin.riders.emergency_phone') }} *</label><input class="form-control" id="emergency_phone" name="emergency_phone" required maxlength="20" dir="ltr" placeholder="+2499XXXXXXXX" value="{{ old('emergency_phone') }}">{!! $err('emergency_phone') !!}</div>
                <div class="form-group full"><label for="address">{{ __('admin.riders.address') }} *</label><input class="form-control" id="address" name="address" required maxlength="255" value="{{ old('address') }}">{!! $err('address') !!}</div>
                <div class="form-group full"><label for="medical_notes">{{ __('admin.riders.medical_notes') }} *</label><textarea class="form-control" id="medical_notes" name="medical_notes" required maxlength="2000" placeholder="{{ __('admin.riders.medical_notes_placeholder') }}">{{ old('medical_notes') }}</textarea>{!! $err('medical_notes') !!}</div>
                <div class="form-group"><label for="has_passport">{{ __('admin.riders.has_passport') }} *</label>
                    <select class="form-control" id="has_passport" name="has_passport" required>
                        <option value="">—</option>
                        @foreach (['yes', 'no'] as $p)<option value="{{ $p }}" @selected(old('has_passport') === $p)>{{ __('admin.common.' . $p) }}</option>@endforeach
                    </select>{!! $err('has_passport') !!}
                </div>
                <div class="form-group"><label for="passport_expiry">{{ __('admin.riders.passport_expiry') }}</label><input class="form-control" type="date" id="passport_expiry" name="passport_expiry" value="{{ old('passport_expiry') }}">{!! $err('passport_expiry') !!}<small class="text-muted">{{ __('admin.riders.passport_expiry_hint') }}</small></div>
                <div class="form-group full"><label for="photo">{{ __('admin.riders.photo') }} *</label><input class="form-control" type="file" id="photo" name="photo" required accept="image/jpeg,image/png,image/webp">{!! $err('photo') !!}<small class="text-muted">{{ __('admin.riders.photo_hint') }}</small></div>
                <div class="form-group full">
                    <label style="display:flex;gap:8px;align-items:flex-start;font-weight:500">
                        <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                        <span>{{ __('admin.riders.terms') }}</span>
                    </label>{!! $err('terms') !!}
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.riders.training_profile') }}</h2><p>{{ __('admin.riders.zones_hint') }}</p></div></div>
            <div class="panel-body form-grid">
                <div class="form-group"><label for="weight_kg">{{ __('admin.riders.weight') }}</label><input class="form-control" type="number" step="0.1" min="25" max="200" id="weight_kg" name="weight_kg" placeholder="{{ __('admin.placeholders.weight') }}" dir="ltr" value="{{ old('weight_kg') }}">{!! $err('weight_kg') !!}</div>
                <div class="form-group"><label for="bike_type">{{ __('admin.riders.bike') }}</label>
                    <select class="form-control" id="bike_type" name="bike_type">
                        @foreach (\App\Models\Rider::BIKE_TYPES as $bike)<option value="{{ $bike }}" @selected(old('bike_type', 'road') === $bike)>{{ __('admin.bikes.' . $bike) }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="ftp_watts">{{ __('admin.riders.ftp') }}</label><input class="form-control" type="number" min="50" max="600" id="ftp_watts" name="ftp_watts" placeholder="{{ __('admin.placeholders.ftp') }}" dir="ltr" value="{{ old('ftp_watts') }}">{!! $err('ftp_watts') !!}</div>
                <div class="form-group"><label for="threshold_hr">{{ __('admin.riders.threshold_hr') }}</label><input class="form-control" type="number" min="90" max="220" id="threshold_hr" name="threshold_hr" placeholder="{{ __('admin.placeholders.threshold_hr') }}" dir="ltr" value="{{ old('threshold_hr') }}">{!! $err('threshold_hr') !!}</div>
                <div class="form-group"><label for="max_hr">{{ __('admin.riders.max_hr') }}</label><input class="form-control" type="number" min="100" max="230" id="max_hr" name="max_hr" placeholder="{{ __('admin.placeholders.max_hr') }}" dir="ltr" value="{{ old('max_hr') }}">{!! $err('max_hr') !!}</div>
            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ __('admin.riders.add_submit') }}</button>
            <a href="{{ route('admin.riders.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
@endsection
