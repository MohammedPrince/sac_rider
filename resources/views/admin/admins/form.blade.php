@extends('admin.layouts.app')
@section('title', $admin ? __('admin.admins.edit') : __('admin.admins.new'))
@section('eyebrow', __('admin.admins.eyebrow'))
@section('page-title', $admin ? __('admin.admins.edit') : __('admin.admins.new'))
@section('content')
    @php $isMe = $admin && $admin->id === auth('admin')->id(); @endphp
    <section class="panel">
        <form method="POST" action="{{ $admin ? route('admin.admins.update', $admin->id) : route('admin.admins.store') }}" class="panel-body">
            @csrf
            @if ($admin) @method('PUT') @endif
            @if ($isMe)<div class="alert alert-info" style="margin-bottom:16px">{{ __('admin.admins.own_account') }}</div>@endif
            <div class="form-grid">
                <div class="form-group"><label for="name">{{ __('admin.admins.name') }} *</label><input class="form-control" id="name" name="name" placeholder="{{ __('admin.placeholders.person_name') }}" required maxlength="150" value="{{ old('name', $admin->name ?? '') }}">@error('name')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="username">{{ __('admin.admins.username') }} *</label><input class="form-control" id="username" name="username" placeholder="{{ __('admin.placeholders.username') }}" dir="ltr" required maxlength="150" autocomplete="off" value="{{ old('username', $admin->username ?? '') }}">@error('username')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="email">{{ __('admin.admins.email') }}</label><input class="form-control" type="email" id="email" name="email" placeholder="{{ __('admin.placeholders.email') }}" dir="ltr" value="{{ old('email', $admin->email ?? '') }}">@error('email')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="role">{{ __('admin.admins.role') }}</label>
                    <select class="form-control" id="role" name="role" @disabled($isMe)>
                        @foreach (\App\Models\Admin::ROLES as $role)<option value="{{ $role }}" @selected(old('role', $admin->role ?? 'coach') === $role)>{{ __('admin.roles.' . $role) }}</option>@endforeach
                    </select>
                    @if ($isMe)<input type="hidden" name="role" value="{{ $admin->role }}">@endif
                    <small class="hint">{{ __('admin.admins.role_hint') }}</small>
                </div>
                <div class="form-group"><label for="is_active">{{ __('admin.common.status') }}</label>
                    <select class="form-control" id="is_active" name="is_active" @disabled($isMe)>
                        <option value="1" @selected((string) old('is_active', (int) ($admin->is_active ?? true)) === '1')>{{ __('admin.common.active') }}</option>
                        <option value="0" @selected((string) old('is_active', (int) ($admin->is_active ?? true)) === '0')>{{ __('admin.common.inactive') }}</option>
                    </select>
                    @if ($isMe)<input type="hidden" name="is_active" value="1">@endif
                </div>
                <div></div>
                <div class="form-group"><label for="password">{{ __('admin.admins.password') }} {{ $admin ? '' : '*' }}</label><input class="form-control" type="password" id="password" name="password" placeholder="{{ $admin ? __('admin.placeholders.keep_password') : __('admin.placeholders.new_password') }}" dir="ltr" autocomplete="new-password" @required(!$admin)>@error('password')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="password_confirmation">{{ __('admin.admins.password_confirm') }}</label><input class="form-control" type="password" id="password_confirmation" name="password_confirmation" placeholder="{{ __('admin.placeholders.password_confirm') }}" dir="ltr" autocomplete="new-password"></div>
                <small class="hint full">{{ __('admin.admins.password_hint') }}</small>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ $admin ? __('admin.common.save_changes') : __('admin.common.create') }}</button>
                <a href="{{ route('admin.admins.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
            </div>
        </form>
    </section>
@endsection
