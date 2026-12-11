@extends('admin.layouts.app')
@section('title', $rider->full_name)
@section('eyebrow', __('admin.riders.eyebrow'))
@section('page-title', $rider->full_name)
@section('page-description')
    @include('admin.partials.status-pill', ['status' => $rider->status])
    @if ($rider->approved_at && $rider->approver)
        <span class="muted">· {{ __('admin.riders.approved_by', ['name' => $rider->approver->name, 'date' => $rider->approved_at->format('Y-m-d')]) }}</span>
    @endif
@endsection
@section('page-actions')
    <a href="{{ route('admin.riders.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    <a href="{{ route('admin.reports.rider', $rider->id) }}" class="btn btn-secondary">{{ __('admin.reports.performance') }}</a>
    @if (auth('admin')->user()->canEdit())
        @unless ($rider->isBlocked())
            <a href="{{ route('admin.notifications.create', ['riders' => [$rider->id]]) }}" class="btn btn-secondary">{{ __('admin.notifications.send_to_rider') }}</a>
        @endunless
        <a href="{{ route('admin.riders.edit', $rider->id) }}" class="btn btn-primary">{{ __('admin.common.edit') }}</a>
    @endif
@endsection
@section('content')
    @php
        $actions = [
            'pending' => ['approve' => 'btn-success', 'reject' => 'btn-danger'],
            'approved' => ['suspend' => 'btn-danger'],
            'suspended' => ['reactivate' => 'btn-success'],
            'rejected' => ['approve' => 'btn-success'],
        ][$rider->status] ?? [];
    @endphp

    @if ($actions && auth('admin')->user()->canEdit())
        <section class="panel">
            <form method="POST" action="{{ route('admin.riders.status', $rider->id) }}" class="panel-body filter-bar" data-confirm="{{ __('admin.riders.confirm_status') }}">
                @csrf
                @foreach ($actions as $action => $class)
                    <button type="submit" name="action" value="{{ $action }}" class="btn {{ $class }}">{{ __('admin.riders.' . $action) }}</button>
                @endforeach
            </form>
        </section>
    @endif

    <div class="grid-2">
        <div class="stack">
            <section class="panel">
                <div class="panel-heading"><h2>{{ __('admin.riders.rides_title') }}</h2><span class="pill pill-blue">{{ $rider->rides_count }}</span></div>
                @if ($rider->rides->isEmpty())
                    <p class="empty">{{ __('admin.riders.no_rides') }}</p>
                @else
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>{{ __('admin.riders.joined') }}</th>
                                    <th>{{ __('admin.workouts.title') }}</th>
                                    <th>{{ __('admin.riders.distance') }}</th>
                                    <th>{{ __('admin.riders.time') }}</th>
                                    <th>{{ __('admin.riders.avg_speed') }}</th>
                                    <th>{{ __('admin.riders.power') }}</th>
                                    <th>{{ __('admin.riders.hr') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rider->rides as $ride)
                                    <tr>
                                        <td class="muted">{{ $ride->started_at->format('Y-m-d H:i') }}</td>
                                        <td>{{ $ride->workout?->tr('title') ?? __('admin.riders.free_ride') }}</td>
                                        <td dir="ltr">{{ $ride->distanceKm() }} km</td>
                                        <td dir="ltr">{{ format_duration($ride->moving_seconds) }}</td>
                                        <td dir="ltr">{{ $ride->avg_speed_kmh ?? '—' }}</td>
                                        <td dir="ltr">
                                            {{ $ride->normalized_power ?? $ride->avg_power ?? '—' }}
                                            @if ($ride->power_source === 'gps_estimate' && ($ride->normalized_power || $ride->avg_power))
                                                <span class="muted">{{ __('admin.riders.est') }}</span>
                                            @endif
                                        </td>
                                        <td dir="ltr">{{ $ride->avg_hr ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="panel">
                <div class="panel-heading"><h2>{{ __('admin.riders.assigned_plans') }}</h2></div>
                @forelse ($rider->assignments as $assignment)
                    <div style="padding:12px 20px;border-bottom:1px solid #EEF2F6;display:flex;justify-content:space-between;gap:10px">
                        <a href="{{ route('admin.plans.show', $assignment->plan_id) }}"><strong>{{ $assignment->plan?->tr('title') }}</strong></a>
                        <span class="muted">{{ __('admin.plans.start_date') }}: {{ $assignment->start_date->format('Y-m-d') }}</span>
                    </div>
                @empty
                    <p class="empty">{{ __('admin.riders.no_plans') }}</p>
                @endforelse
            </section>
        </div>

        <div class="stack">
            <section class="panel">
                <div class="panel-heading"><h2>{{ __('admin.riders.training_profile') }}</h2></div>
                <dl class="facts panel-body">
                    <div><dt>{{ __('admin.riders.ftp') }}</dt><dd dir="ltr">{{ $rider->ftp_watts ?? '—' }}</dd></div>
                    <div><dt>{{ __('admin.riders.wkg') }}</dt><dd dir="ltr">{{ $rider->wattsPerKg() ?? '—' }}</dd></div>
                    <div><dt>{{ __('admin.riders.weight') }}</dt><dd dir="ltr">{{ $rider->weight_kg ?? '—' }}</dd></div>
                    <div><dt>{{ __('admin.riders.bike') }}</dt><dd>{{ __('admin.bikes.' . $rider->bike_type) }}</dd></div>
                    <div><dt>{{ __('admin.riders.threshold_hr') }}</dt><dd dir="ltr">{{ $rider->threshold_hr ?? '—' }}</dd></div>
                    <div><dt>{{ __('admin.riders.max_hr') }}</dt><dd dir="ltr">{{ $rider->max_hr ?? '—' }}</dd></div>
                </dl>
                @if (!$rider->ftp_watts && !$rider->threshold_hr)
                    <p class="hint" style="padding:0 20px 18px;margin:0">{{ __('admin.riders.zones_hint') }}</p>
                @endif
            </section>

            <section class="panel">
                <div class="panel-heading"><h2>{{ __('admin.riders.profile') }}</h2></div>
                <dl class="facts panel-body">
                    <div><dt>{{ __('admin.riders.phone') }}</dt><dd dir="ltr" class="ltr">{{ $rider->phone }}</dd></div>
                    <div><dt>{{ __('admin.riders.email') }}</dt><dd dir="ltr" class="ltr">{{ $rider->email ?: '—' }}</dd></div>
                    <div><dt>{{ __('admin.riders.city') }}</dt><dd>{{ $rider->city ?: '—' }}</dd></div>
                    <div><dt>{{ __('admin.riders.language') }}</dt><dd>{{ $rider->language === 'ar' ? __('admin.common.arabic') : __('admin.common.english') }}</dd></div>
                    <div><dt>{{ __('admin.riders.groups') }}</dt><dd>{{ $rider->groups->map->tr('name')->join('، ') ?: '—' }}</dd></div>
                    <div><dt>{{ __('admin.riders.last_login') }}</dt><dd>{{ $rider->last_login_at?->diffForHumans() ?? __('admin.riders.never') }}</dd></div>
                    @if ($rider->admin_note)
                        <div class="full" style="grid-column:1/-1"><dt>{{ __('admin.riders.note') }}</dt><dd style="font-weight:400;white-space:pre-line">{{ $rider->admin_note }}</dd></div>
                    @endif
                </dl>
            </section>

            @php
                $access = match (true) {
                    !$rider->email => 'no_email',
                    (bool) $rider->password => 'password_set',
                    $rider->hasSetupCode() => 'waiting',
                    $rider->setup_code_hash !== null => 'expired',
                    default => 'none',
                };
            @endphp
            <section class="panel" id="app-access">
                <div class="panel-heading"><h2>{{ __('admin.riders.app_access') }}</h2></div>
                <div class="panel-body stack">
                    @if (session('setup_code'))
                        <div class="alert alert-warning setup-code">
                            <div class="hint">{{ __('admin.riders.setup_code') }}</div>
                            <div class="setup-code-row">
                                <code dir="ltr" class="setup-code-value" id="setup-code">{{ session('setup_code') }}</code>
                                <button type="button" class="btn btn-secondary" data-copy="#setup-code" data-copied="{{ __('admin.riders.copied') }}">{{ __('admin.riders.copy') }}</button>
                            </div>
                            <p style="margin:6px 0 0">{{ __('admin.riders.setup_code_once', ['days' => \App\Models\Rider::SETUP_CODE_DAYS]) }}</p>
                            <p style="margin:6px 0 0">{{ __('admin.riders.setup_code_steps', ['email' => $rider->email]) }}</p>
                        </div>
                    @endif

                    <p style="margin:0">
                        @switch($access)
                            @case('no_email') {{ __('admin.riders.access_no_email') }} @break
                            @case('password_set') {{ __('admin.riders.access_password_set') }} @break
                            @case('waiting') {{ __('admin.riders.access_waiting', ['date' => $rider->setup_code_expires_at->format('Y-m-d')]) }} @break
                            @case('expired') {{ __('admin.riders.access_expired') }} @break
                            @default {{ __('admin.riders.access_none') }}
                        @endswitch
                    </p>

                    @if (auth('admin')->user()->canEdit() && $access !== 'no_email')
                        <form method="POST" action="{{ route('admin.riders.reset-password', $rider->id) }}"
                              data-confirm="{{ $access === 'password_set' ? __('admin.riders.confirm_reset_password') : __('admin.riders.confirm_setup_code') }}">
                            @csrf
                            <button type="submit" class="btn {{ $access === 'password_set' ? 'btn-danger' : 'btn-primary' }}">
                                {{ $access === 'password_set' ? __('admin.riders.reset_password') : __('admin.riders.make_setup_code') }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.riders.password', $rider->id) }}" class="stack"
                              data-confirm="{{ __('admin.riders.confirm_change_password') }}" style="border-top:1px solid #EEF2F6;padding-top:14px">
                            @csrf
                            <strong>{{ $rider->password ? __('admin.riders.change_password') : __('admin.riders.set_password') }}</strong>
                            <div class="form-group" style="margin:0">
                                <label for="new_password">{{ __('admin.riders.new_password') }}</label>
                                <input class="form-control" type="password" id="new_password" name="password" required minlength="8" maxlength="255" dir="ltr" autocomplete="new-password" placeholder="{{ __('admin.placeholders.new_password') }}">
                                @error('password')<small class="text-danger">{{ $message }}</small>@enderror
                            </div>
                            <div class="form-group" style="margin:0">
                                <label for="new_password_confirmation">{{ __('admin.riders.app_password_confirm') }}</label>
                                <input class="form-control" type="password" id="new_password_confirmation" name="password_confirmation" required minlength="8" maxlength="255" dir="ltr" autocomplete="new-password" placeholder="{{ __('admin.placeholders.password_confirm') }}">
                            </div>
                            <small class="text-muted">{{ __('admin.riders.change_password_hint') }}</small>
                            <div><button type="submit" class="btn btn-primary">{{ $rider->password ? __('admin.riders.change_password') : __('admin.riders.set_password') }}</button></div>
                        </form>
                    @endif
                </div>
            </section>

            <section class="panel" id="app-switch">
                <div class="panel-heading">
                    <h2>{{ __('admin.riders.app_switch') }}</h2>
                    <span class="pill {{ $rider->app_enabled ? 'pill-green' : 'pill-red' }}">{{ $rider->app_enabled ? __('admin.app_control.is_on') : __('admin.app_control.is_off') }}</span>
                </div>
                <div class="panel-body stack">
                    <p style="margin:0">{{ $rider->app_enabled ? __('admin.riders.app_on_text') : __('admin.riders.app_off_text') }}</p>
                    @if (auth('admin')->user()->canEdit())
                        <form method="POST" action="{{ route('admin.riders.app-access', $rider->id) }}"
                              @if ($rider->app_enabled) data-confirm="{{ __('admin.riders.confirm_app_off') }}" @endif>
                            @csrf
                            <input type="hidden" name="enabled" value="{{ $rider->app_enabled ? '0' : '1' }}">
                            <button type="submit" class="btn {{ $rider->app_enabled ? 'btn-danger' : 'btn-success' }}">
                                {{ $rider->app_enabled ? __('admin.riders.turn_app_off') : __('admin.riders.turn_app_on') }}
                            </button>
                        </form>
                    @endif
                </div>
            </section>

            @if (auth('admin')->user()->isSuperAdmin())
                <div>
                    <form method="POST" action="{{ route('admin.riders.destroy', $rider->id) }}" data-confirm="{{ __('admin.common.confirm_delete') }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger" type="submit">{{ __('admin.common.delete') }}</button>
                    </form>
                    <p class="hint">{{ __('admin.riders.delete_hint') }}</p>
                </div>
            @endif
        </div>
    </div>
@endsection
