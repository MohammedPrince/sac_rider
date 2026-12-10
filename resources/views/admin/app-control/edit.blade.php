@extends('admin.layouts.app')
@section('title', __('admin.app_control.title'))
@section('eyebrow', __('admin.app_control.eyebrow'))
@section('page-title', __('admin.app_control.title'))
@section('page-description', __('admin.app_control.description'))
@section('content')
    @php $on = old('enabled', $settings['enabled'] ? '1' : '0') === '1'; @endphp
    <form method="POST" action="{{ route('admin.app-control.update') }}" class="stack"
          data-confirm="{{ __('admin.app_control.confirm') }}">
        @csrf
        @method('PUT')
        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>{{ __('admin.app_control.all_riders') }}</h2>
                    <p>{{ __('admin.app_control.all_riders_hint') }}</p>
                </div>
                <span class="pill {{ $settings['enabled'] ? 'pill-green' : 'pill-red' }}">
                    {{ $settings['enabled'] ? __('admin.app_control.is_on') : __('admin.app_control.is_off') }}
                </span>
            </div>
            <div class="panel-body stack">
                <div class="form-group">
                    <label style="display:flex;gap:8px;align-items:center;font-weight:500">
                        <input type="radio" name="enabled" value="1" @checked($on)> {{ __('admin.app_control.turn_on') }}
                    </label>
                    <label style="display:flex;gap:8px;align-items:center;font-weight:500">
                        <input type="radio" name="enabled" value="0" @checked(!$on)> {{ __('admin.app_control.turn_off') }}
                    </label>
                </div>
                <div class="form-grid">
                    <div class="form-group"><label for="message_en">{{ __('admin.app_control.message_en') }}</label>
                        <textarea class="form-control" id="message_en" name="message_en" maxlength="500" dir="ltr" placeholder="{{ __('api.errors.app_disabled', [], 'en') }}">{{ old('message_en', $settings['message_en']) }}</textarea>
                        @error('message_en')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                    <div class="form-group"><label for="message_ar">{{ __('admin.app_control.message_ar') }}</label>
                        <textarea class="form-control" id="message_ar" name="message_ar" maxlength="500" dir="rtl" placeholder="{{ __('api.errors.app_disabled', [], 'ar') }}">{{ old('message_ar', $settings['message_ar']) }}</textarea>
                        @error('message_ar')<small class="text-danger">{{ $message }}</small>@enderror
                    </div>
                </div>
                <p class="hint" style="margin:0">{{ __('admin.app_control.message_hint') }}</p>
            </div>
        </section>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">{{ __('admin.common.save_changes') }}</button>
        </div>
    </form>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>{{ __('admin.app_control.one_rider') }}</h2>
                <p>{{ __('admin.app_control.one_rider_hint') }}</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.riders.name') }}</th>
                        <th>{{ __('admin.riders.phone') }}</th>
                        <th>{{ __('admin.common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ridersOff as $rider)
                        <tr>
                            <td><a href="{{ route('admin.riders.show', $rider->id) }}"><strong>{{ $rider->full_name }}</strong></a></td>
                            <td dir="ltr" class="ltr">{{ $rider->phone }}</td>
                            <td>@include('admin.partials.status-pill', ['status' => $rider->status])</td>
                            <td>
                                <form method="POST" action="{{ route('admin.riders.app-access', $rider->id) }}">
                                    @csrf
                                    <input type="hidden" name="enabled" value="1">
                                    <button class="btn btn-success btn-sm" type="submit">{{ __('admin.app_control.turn_on_for_rider') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">{{ __('admin.app_control.none_off') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
