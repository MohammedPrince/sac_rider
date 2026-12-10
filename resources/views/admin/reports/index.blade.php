@extends('admin.layouts.app')
@section('title', __('admin.reports.title'))
@section('eyebrow', __('admin.reports.eyebrow'))
@section('page-title', __('admin.reports.title'))
@section('page-description', __('admin.reports.description'))
@section('page-actions')
    <a href="{{ route('admin.reports.export', request()->only('from', 'to', 'group_id')) }}" class="btn btn-secondary">{{ __('admin.reports.export_csv') }}</a>
    <button type="button" class="btn btn-secondary" onclick="window.print()">{{ __('admin.reports.print') }}</button>
@endsection
@section('content')
    @php
        $query = request()->only('from', 'to', 'group_id');
        $maxKm = max(1, collect($weeks)->max('distance_km'));
        $labelEvery = (int) ceil(count($weeks) / 14);   // long periods: label every 2nd/4th week so dates do not overlap
        $sortLink = fn(string $key) => request()->fullUrlWithQuery(['sort' => $key]);
    @endphp

    @include('admin.reports._filters')

    <p class="muted" style="margin:0">{{ __('admin.reports.period', ['from' => $from->translatedFormat('j M Y'), 'to' => $to->translatedFormat('j M Y'), 'weeks' => count($weeks)]) }}</p>

    <section class="stats">
        <div class="stat accent"><p>{{ __('admin.reports.active_riders') }}</p><strong>{{ $totals['active_riders'] }} <small class="muted">/ {{ $totals['riders'] }}</small></strong></div>
        <div class="stat"><p>{{ __('admin.reports.rides') }}</p><strong>{{ number_format($totals['rides']) }}</strong><small>{{ __('admin.reports.per_rider_week', ['count' => $totals['rides_per_rider_week']]) }}</small></div>
        <div class="stat"><p>{{ __('admin.reports.distance') }}</p><strong dir="ltr">{{ number_format($totals['distance_km'], 1) }} km</strong></div>
        <div class="stat"><p>{{ __('admin.reports.moving_time') }}</p><strong dir="ltr">{{ format_duration($totals['moving_seconds']) }}</strong></div>
        <div class="stat"><p>{{ __('admin.reports.plan_adherence') }}</p><strong dir="ltr">{{ $planned_total ? round($planned_done / $planned_total * 100) . '%' : '—' }}</strong><small>{{ __('admin.reports.sessions_done', ['done' => $planned_done, 'planned' => $planned_total]) }}</small></div>
    </section>

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.reports.weekly_volume') }}</h2><p>{{ __('admin.reports.weekly_volume_hint') }}</p></div></div>
            <div class="panel-body">
                <div class="chart-bars" role="img" aria-label="{{ __('admin.reports.weekly_volume') }}">
                    @foreach ($weeks as $w)
                        <div class="bar" title="{{ $w['week']->translatedFormat('j M') }}: {{ $w['distance_km'] }} km · {{ $w['rides'] }} {{ __('admin.reports.rides') }} · {{ $w['riders'] }} {{ __('admin.reports.riders') }}">
                            <b dir="ltr">{{ $w['distance_km'] && $labelEvery === 1 ? round($w['distance_km']) : '' }}</b>
                            <span class="fill" style="height:{{ round($w['distance_km'] / $maxKm * 130) }}px"></span>
                            <small>{{ $loop->index % $labelEvery === 0 ? $w['week']->translatedFormat('j/n') : '' }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.reports.time_in_zones') }}</h2></div>
            @include('admin.reports._zones')
        </section>
    </div>

    <section class="panel">
        <div class="panel-heading"><div><h2>{{ __('admin.reports.riders_table') }}</h2><p>{{ __('admin.reports.riders_table_hint') }}</p></div></div>
        @if ($rows->isEmpty())
            <p class="empty">{{ __('admin.reports.no_riders') }}</p>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.riders.name') }}</th>
                            <th><a class="sort-link {{ $sort === 'rides' ? 'active' : '' }}" href="{{ $sortLink('rides') }}">{{ __('admin.reports.rides') }}</a></th>
                            <th><a class="sort-link {{ $sort === 'distance_km' ? 'active' : '' }}" href="{{ $sortLink('distance_km') }}">{{ __('admin.reports.distance') }}</a></th>
                            <th><a class="sort-link {{ $sort === 'moving_seconds' ? 'active' : '' }}" href="{{ $sortLink('moving_seconds') }}">{{ __('admin.reports.moving_time') }}</a></th>
                            <th>{{ __('admin.reports.avg_speed') }}</th>
                            <th><a class="sort-link {{ $sort === 'avg_power' ? 'active' : '' }}" href="{{ $sortLink('avg_power') }}">{{ __('admin.reports.avg_power') }}</a></th>
                            <th><a class="sort-link {{ $sort === 'best_20' ? 'active' : '' }}" href="{{ $sortLink('best_20') }}">{{ __('admin.reports.best_20') }}</a></th>
                            <th>{{ __('admin.reports.est_ftp') }}</th>
                            <th>{{ __('admin.reports.avg_hr') }}</th>
                            <th><a class="sort-link {{ $sort === 'consistency' ? 'active' : '' }}" href="{{ $sortLink('consistency') }}">{{ __('admin.reports.consistency') }}</a></th>
                            <th><a class="sort-link {{ $sort === 'plan_pct' ? 'active' : '' }}" href="{{ $sortLink('plan_pct') }}">{{ __('admin.reports.plan') }}</a></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.reports.rider', [$r['rider']->id] + $query) }}"><strong>{{ $r['rider']->full_name }}</strong></a>
                                    <br><span class="muted">{{ $r['rider']->groups->map->tr('name')->join('، ') ?: '—' }}</span>
                                </td>
                                <td dir="ltr">{{ $r['rides'] }}</td>
                                <td dir="ltr">{{ number_format($r['distance_km'], 1) }} km</td>
                                <td dir="ltr">{{ format_duration($r['moving_seconds']) }}</td>
                                <td dir="ltr">{{ $r['avg_speed'] ?? '—' }}</td>
                                <td dir="ltr">{{ $r['avg_power'] ?? '—' }}@if ($r['avg_power'] && $r['avg_power_estimated'])<span class="est-tag">{{ __('admin.riders.est') }}</span>@endif</td>
                                <td dir="ltr">{{ $r['best_20'] ?? '—' }}@if ($r['best_20'] && $r['best_20_estimated'])<span class="est-tag">{{ __('admin.riders.est') }}</span>@endif</td>
                                <td>
                                    <span dir="ltr">{{ $r['est_ftp'] ?? '—' }}</span>
                                    <span class="muted" dir="ltr">/ {{ $r['rider']->ftp_watts ?? '—' }}</span>
                                    @if ($s = $r['ftp_suggestion'])
                                        <br><span class="pill {{ $s['direction'] === 'down' ? 'pill-orange' : 'pill-green' }}" style="font-size:11px">{{ __('admin.reports.ftp_' . $s['direction']) }}</span>
                                    @endif
                                </td>
                                <td dir="ltr">{{ $r['avg_hr'] ?? '—' }}</td>
                                <td>
                                    <div class="meter {{ $r['consistency'] < 50 ? 'low' : '' }}" title="{{ __('admin.reports.active_weeks', ['count' => $r['active_weeks'], 'weeks' => count($weeks)]) }}"><span style="width:{{ $r['consistency'] }}%"></span></div>
                                    <small class="muted" dir="ltr">{{ $r['consistency'] }}%</small>
                                </td>
                                <td>
                                    @if ($r['plan_planned'])
                                        <div class="meter {{ $r['plan_pct'] < 60 ? 'low' : '' }}"><span style="width:{{ $r['plan_pct'] }}%"></span></div>
                                        <small class="muted" dir="ltr">{{ $r['plan_done'] }}/{{ $r['plan_planned'] }}</small>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="hint" style="padding:12px 20px;margin:0">{{ __('admin.reports.table_notes') }}</p>
        @endif
    </section>

    <section class="panel">
        <div class="panel-heading"><div><h2>{{ __('admin.reports.inactive_title') }}</h2><p>{{ __('admin.reports.inactive_hint') }}</p></div><span class="pill pill-orange">{{ $inactive->count() }}</span></div>
        @forelse ($inactive as $r)
            <div style="display:flex;align-items:center;gap:12px;padding:12px 20px;border-bottom:1px solid #EEF2F6">
                <span class="avatar">{{ name_initials($r['rider']->full_name) }}</span>
                <div style="flex:1;min-width:0">
                    <a href="{{ route('admin.reports.rider', [$r['rider']->id] + $query) }}"><strong>{{ $r['rider']->full_name }}</strong></a><br>
                    <span class="muted">{{ $r['last_ride_at'] ? __('admin.reports.last_ride', ['when' => $r['last_ride_at']->diffForHumans()]) : __('admin.reports.never_rode') }}</span>
                </div>
            </div>
        @empty
            <p class="empty">{{ __('admin.reports.inactive_empty') }}</p>
        @endforelse
    </section>
@endsection
