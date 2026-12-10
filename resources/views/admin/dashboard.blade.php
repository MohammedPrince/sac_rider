@extends('admin.layouts.app')
@section('title', __('admin.dashboard.title'))
@section('eyebrow', __('admin.dashboard.eyebrow'))
@section('page-title', __('admin.dashboard.title'))
@section('page-description', __('admin.dashboard.description'))
@section('page-actions')
    @if (auth('admin')->user()->canEdit())
        <a href="{{ route('admin.workouts.create') }}" class="btn btn-secondary">{{ __('admin.dashboard.new_workout') }}</a>
        <a href="{{ route('admin.plans.create') }}" class="btn btn-secondary">{{ __('admin.dashboard.new_plan') }}</a>
        <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary">{{ __('admin.dashboard.new_announcement') }}</a>
    @endif
@endsection
@section('content')
    <section class="stats">
        <div class="stat accent"><p>{{ __('admin.dashboard.approved_riders') }}</p><strong>{{ $counts['approved'] }}</strong></div>
        <a class="stat {{ $counts['pending'] ? 'warn' : '' }}" href="{{ route('admin.riders.index', ['status' => 'pending']) }}" style="color:inherit"><p>{{ __('admin.dashboard.pending_riders') }}</p><strong>{{ $counts['pending'] }}</strong></a>
        <div class="stat"><p>{{ __('admin.dashboard.rides_week') }}</p><strong>{{ $counts['rides_week'] }}</strong><small>{{ __('admin.dashboard.active_riders_week', ['count' => $counts['active_riders_week']]) }}</small></div>
        <div class="stat"><p>{{ __('admin.dashboard.km_week') }}</p><strong>{{ number_format($counts['km_week'], 1) }}</strong></div>
        <div class="stat"><p>{{ __('admin.dashboard.active_workouts') }}</p><strong>{{ $counts['workouts'] }}</strong></div>
        <div class="stat"><p>{{ __('admin.dashboard.active_plans') }}</p><strong>{{ $counts['plans'] }}</strong></div>
    </section>

    {{-- Website visitors (landing page). One visitor = one browser per day; no IP addresses are kept. --}}
    @php $maxDay = max(1, collect($visits['days'])->max('visitors')); @endphp
    <section class="panel" style="margin-bottom:20px">
        <div class="panel-heading">
            <div><h2>{{ __('admin.dashboard.visitors_title') }}</h2><p>{{ __('admin.dashboard.visitors_hint') }}</p></div>
            <a href="{{ route('home') }}" class="btn btn-secondary btn-sm" target="_blank" rel="noopener">{{ __('admin.dashboard.open_site') }}</a>
        </div>
        <div class="panel-body">
            <div class="stats" style="margin-bottom:18px">
                <div class="stat accent"><p>{{ __('admin.dashboard.visitors_today') }}</p><strong>{{ number_format($visits['today']) }}</strong></div>
                <div class="stat"><p>{{ __('admin.dashboard.visitors_week') }}</p><strong>{{ number_format($visits['week']) }}</strong></div>
                <div class="stat"><p>{{ __('admin.dashboard.visitors_month') }}</p><strong>{{ number_format($visits['month']) }}</strong></div>
                <div class="stat"><p>{{ __('admin.dashboard.total_visits') }}</p><strong>{{ number_format($visits['total_visits']) }}</strong><small>{{ __('admin.dashboard.total_visitors', ['count' => number_format($visits['total_visitors'])]) }}</small></div>
            </div>
            <div style="display:flex;align-items:flex-end;gap:6px;height:110px" role="img" aria-label="{{ __('admin.dashboard.visitors_chart') }}">
                @foreach ($visits['days'] as $day)
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;height:100%;justify-content:flex-end" title="{{ \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('D j M') }}: {{ $day['visitors'] }}">
                        <small class="muted" dir="ltr" style="font-size:11px">{{ $day['visitors'] ?: '' }}</small>
                        <span style="display:block;width:100%;max-width:28px;border-radius:6px 6px 2px 2px;background:{{ $loop->last ? 'var(--primary)' : 'var(--sky)' }};height:{{ max(3, round($day['visitors'] / $maxDay * 80)) }}px"></span>
                        <small class="muted" style="font-size:10px">{{ \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('j') }}</small>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.dashboard.latest_rides') }}</h2></div>
            @if ($latestRides->isEmpty())
                <p class="empty">{{ __('admin.dashboard.rides_empty') }}</p>
            @else
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>{{ __('admin.riders.name') }}</th>
                                <th>{{ __('admin.workouts.title') }}</th>
                                <th>{{ __('admin.riders.distance') }}</th>
                                <th>{{ __('admin.riders.time') }}</th>
                                <th>{{ __('admin.riders.avg_speed') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($latestRides as $ride)
                                <tr>
                                    <td><a href="{{ route('admin.riders.show', $ride->rider_id) }}"><strong>{{ $ride->rider?->full_name }}</strong></a><br><span class="muted">{{ $ride->started_at->diffForHumans() }}</span></td>
                                    <td>{{ $ride->workout?->tr('title') ?? __('admin.riders.free_ride') }}</td>
                                    <td dir="ltr">{{ $ride->distanceKm() }} km</td>
                                    <td dir="ltr">{{ format_duration($ride->moving_seconds) }}</td>
                                    <td dir="ltr">{{ $ride->avg_speed_kmh ?? '—' }} km/h</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.dashboard.pending_title') }}</h2></div>
            @forelse ($pendingRiders as $rider)
                <div style="display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid #EEF2F6">
                    <span class="avatar">{{ name_initials($rider->full_name) }}</span>
                    <div style="flex:1;min-width:0">
                        <strong>{{ $rider->full_name }}</strong><br>
                        <span class="muted" dir="ltr">{{ $rider->phone }}</span>
                    </div>
                    <a href="{{ route('admin.riders.show', $rider->id) }}" class="btn btn-secondary btn-sm">{{ __('admin.dashboard.review') }}</a>
                </div>
            @empty
                <p class="empty">{{ __('admin.dashboard.pending_empty') }}</p>
            @endforelse
        </section>
    </div>
@endsection
