@extends('admin.layouts.app')
@section('title', __('admin.reports.rider_title', ['name' => $rider->full_name]))
@section('eyebrow', __('admin.reports.eyebrow'))
@section('page-title', $rider->full_name)
@section('page-description', __('admin.reports.rider_description'))
@section('page-actions')
    <a href="{{ route('admin.reports.index', request()->only('from', 'to')) }}" class="btn btn-secondary">{{ __('admin.reports.back_to_club') }}</a>
    <a href="{{ route('admin.riders.show', $rider->id) }}" class="btn btn-secondary">{{ __('admin.reports.rider_profile') }}</a>
    <button type="button" class="btn btn-secondary" onclick="window.print()">{{ __('admin.reports.print') }}</button>
@endsection
@section('content')
    @php
        $maxKm = max(1, collect($weeks)->max('distance_km'));
        $labelEvery = (int) ceil(count($weeks) / 8);   // long periods: label every 2nd/4th week so dates do not overlap
        $maxW = max(1, collect($power_weeks)->map(fn($w) => max($w['best_20_measured'] ?? 0, $w['best_20_estimated'] ?? 0))->max());
        $est = '<span class="est-tag">' . e(__('admin.riders.est')) . '</span>';
    @endphp

    @include('admin.reports._filters')

    <p class="muted" style="margin:0">{{ __('admin.reports.period', ['from' => $from->translatedFormat('j M Y'), 'to' => $to->translatedFormat('j M Y'), 'weeks' => count($weeks)]) }}</p>

    <section class="stats">
        <div class="stat accent"><p>{{ __('admin.reports.rides') }}</p><strong>{{ $totals['rides'] }}</strong><small>{{ __('admin.reports.indoor_count', ['count' => $totals['indoor']]) }}</small></div>
        <div class="stat"><p>{{ __('admin.reports.distance') }}</p><strong dir="ltr">{{ number_format($totals['distance_km'], 1) }} km</strong></div>
        <div class="stat"><p>{{ __('admin.reports.moving_time') }}</p><strong dir="ltr">{{ format_duration($totals['moving_seconds']) }}</strong></div>
        <div class="stat"><p>{{ __('admin.reports.consistency') }}</p><strong dir="ltr">{{ $consistency }}%</strong><small>{{ __('admin.reports.consistency_hint') }}</small></div>
        <div class="stat"><p>{{ __('admin.reports.plan_adherence') }}</p><strong dir="ltr">{{ $plan['pct'] !== null ? $plan['pct'] . '%' : '—' }}</strong><small>{{ __('admin.reports.sessions_done', ['done' => $plan['done'], 'planned' => $plan['planned']]) }}</small></div>
    </section>

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.reports.fitness') }}</h2></div>
            <dl class="facts panel-body">
                <div><dt>{{ __('admin.reports.avg_speed') }}</dt><dd dir="ltr">{{ $totals['avg_speed'] ? $totals['avg_speed'] . ' km/h' : '—' }}</dd></div>
                <div><dt>{{ __('admin.reports.avg_power') }}</dt><dd dir="ltr">{{ $totals['avg_power'] ? $totals['avg_power'] . ' W' : '—' }}@if ($totals['avg_power'] && $totals['avg_power_estimated']){!! $est !!}@endif</dd></div>
                <div><dt>{{ __('admin.reports.best_20') }}</dt><dd dir="ltr">{{ $totals['best_20'] ? $totals['best_20'] . ' W' : '—' }}@if ($totals['best_20'] && $totals['best_20_estimated']){!! $est !!}@endif</dd></div>
                <div><dt>{{ __('admin.reports.est_ftp') }}</dt><dd dir="ltr">{{ $totals['est_ftp'] ? $totals['est_ftp'] . ' W' : '—' }}@if ($totals['est_ftp'] && $totals['best_20_estimated']){!! $est !!}@endif</dd></div>
                <div><dt>{{ __('admin.riders.ftp') }}</dt><dd dir="ltr">{{ $rider->ftp_watts ? $rider->ftp_watts . ' W' : '—' }}</dd></div>
                <div><dt>{{ __('admin.riders.wkg') }}</dt><dd dir="ltr">{{ $rider->wattsPerKg() ?? '—' }}</dd></div>
                <div><dt>{{ __('admin.reports.avg_hr') }}</dt><dd dir="ltr">{{ $totals['avg_hr'] ?? '—' }}</dd></div>
                <div><dt>{{ __('admin.reports.max_hr') }}</dt><dd dir="ltr">{{ $totals['max_hr'] ?? '—' }}</dd></div>
            </dl>
            <div style="padding:0 20px 18px">
                @if ($ftp_suggestion)
                    <p class="alert {{ $ftp_suggestion['direction'] === 'down' ? 'alert-warning' : 'alert-success' }}" style="margin:0">
                        {{ __('admin.reports.ftp_advice_' . $ftp_suggestion['direction'], ['ftp' => $ftp_suggestion['ftp'], 'current' => $rider->ftp_watts, 'pct' => abs($ftp_suggestion['pct'] ?? 0)]) }}
                    </p>
                @elseif ($totals['best_20'] && $totals['best_20_estimated'])
                    <p class="hint" style="margin:0">{{ __('admin.reports.ftp_from_estimate') }}</p>
                @elseif ($totals['est_ftp'])
                    <p class="hint" style="margin:0">{{ __('admin.reports.ftp_ok') }}</p>
                @endif
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.reports.time_in_zones') }}</h2></div>
            @include('admin.reports._zones')
        </section>
    </div>

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.reports.weekly_volume') }}</h2><p>{{ __('admin.reports.weekly_volume_rider_hint') }}</p></div></div>
            <div class="panel-body">
                <div class="chart-bars" role="img" aria-label="{{ __('admin.reports.weekly_volume') }}">
                    @foreach ($weeks as $w)
                        <div class="bar" title="{{ $w['week']->translatedFormat('j M') }}: {{ $w['distance_km'] }} km · {{ $w['hours'] }} h · {{ $w['rides'] }} {{ __('admin.reports.rides') }}">
                            <b dir="ltr">{{ $w['distance_km'] && $labelEvery === 1 ? round($w['distance_km']) : '' }}</b>
                            <span class="fill" style="height:{{ round($w['distance_km'] / $maxKm * 130) }}px"></span>
                            <small>{{ $loop->index % $labelEvery === 0 ? $w['week']->translatedFormat('j/n') : '' }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.reports.power_trend') }}</h2><p>{{ __('admin.reports.power_trend_hint') }}</p></div></div>
            <div class="panel-body">
                @if (collect($power_weeks)->every(fn($w) => !$w['best_20_measured'] && !$w['best_20_estimated']))
                    <p class="empty" style="padding:0">{{ __('admin.reports.no_power_data') }}</p>
                @else
                    <div class="chart-bars" role="img" aria-label="{{ __('admin.reports.power_trend') }}">
                        @foreach ($power_weeks as $w)
                            @php $value = $w['best_20_measured'] ?? $w['best_20_estimated']; @endphp
                            <div class="bar" title="{{ $w['week']->translatedFormat('j M') }}: {{ $value ? $value . ' W' : '—' }}{{ !$w['best_20_measured'] && $w['best_20_estimated'] ? ' (' . __('admin.riders.est') . ')' : '' }}">
                                <b dir="ltr">{{ $value && $labelEvery === 1 ? $value : '' }}</b>
                                <span class="fill {{ !$w['best_20_measured'] && $w['best_20_estimated'] ? 'est' : 'alt' }}" style="height:{{ round(($value ?? 0) / $maxW * 130) }}px"></span>
                                <small>{{ $loop->index % $labelEvery === 0 ? $w['week']->translatedFormat('j/n') : '' }}</small>
                            </div>
                        @endforeach
                    </div>
                    <div class="zone-legend" style="margin-top:10px">
                        <span><i class="bar-key alt"></i>{{ __('admin.reports.measured') }}</span>
                        <span><i class="bar-key est"></i>{{ __('admin.reports.estimated') }}</span>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.reports.bests') }}</h2></div>
            @php
                $bestRows = [
                    'longest' => fn($r) => $r->distanceKm() . ' km',
                    'longest_time' => fn($r) => format_duration($r->moving_seconds),
                    'fastest' => fn($r) => $r->avg_speed_kmh . ' km/h',
                    'best_20_measured' => fn($r) => $r->best_20min_power . ' W',
                    'best_20_estimated' => fn($r) => $r->best_20min_power . ' W',
                    'max_hr' => fn($r) => $r->max_hr . ' bpm',
                ];
            @endphp
            @if (collect($bests)->filter()->isEmpty())
                <p class="empty">{{ __('admin.reports.no_rides') }}</p>
            @else
                <dl class="facts panel-body">
                    @foreach ($bestRows as $key => $format)
                        @if ($ride = $bests[$key])
                            <div>
                                <dt>{{ __('admin.reports.best_' . $key) }}</dt>
                                <dd><span dir="ltr">{{ $format($ride) }}</span>@if ($key === 'best_20_estimated'){!! $est !!}@endif<br><small class="muted">{{ $ride->started_at->format('Y-m-d') }}</small></dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
            @endif
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.reports.plan_sessions') }}</h2><p>{{ __('admin.reports.plan_sessions_hint') }}</p></div>
                @if ($plan['planned'])<span class="pill {{ $plan['pct'] < 60 ? 'pill-orange' : 'pill-green' }}" dir="ltr">{{ $plan['done'] }}/{{ $plan['planned'] }}</span>@endif
            </div>
            @if (!$plan['sessions'])
                <p class="empty">{{ __('admin.reports.no_plan_sessions') }}</p>
            @else
                <div class="table-responsive" style="max-height:360px;overflow-y:auto">
                    <table class="data-table">
                        <thead><tr><th>{{ __('admin.reports.date') }}</th><th>{{ __('admin.workouts.title') }}</th><th>{{ __('admin.reports.status') }}</th></tr></thead>
                        <tbody>
                            @foreach (array_reverse($plan['sessions']) as $s)
                                <tr>
                                    <td class="muted" dir="ltr">{{ $s['date']->format('Y-m-d') }}</td>
                                    <td>{{ $s['workout']?->tr('title') ?? '—' }}<br><small class="muted">{{ $s['plan'] }}</small></td>
                                    <td>
                                        <span class="pill {{ ['done' => 'pill-green', 'missed' => 'pill-red', 'upcoming' => 'pill-blue'][$s['status']] }}">{{ __('admin.reports.' . $s['status']) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <section class="panel">
        <div class="panel-heading"><h2>{{ __('admin.reports.rides_in_period') }}</h2><span class="pill pill-blue">{{ $rides->count() }}</span></div>
        @if ($rides->isEmpty())
            <p class="empty">{{ __('admin.reports.no_rides') }}</p>
        @else
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>{{ __('admin.reports.date') }}</th>
                            <th>{{ __('admin.workouts.title') }}</th>
                            <th>{{ __('admin.reports.distance') }}</th>
                            <th>{{ __('admin.reports.moving_time') }}</th>
                            <th>{{ __('admin.reports.avg_speed') }}</th>
                            <th>{{ __('admin.reports.avg_power') }}</th>
                            <th>{{ __('admin.reports.best_20') }}</th>
                            <th>{{ __('admin.reports.avg_hr') }}</th>
                            <th>{{ __('admin.reports.cadence') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rides as $ride)
                            @php $isEst = $ride->power_source === 'gps_estimate'; @endphp
                            <tr>
                                <td class="muted" dir="ltr">{{ $ride->started_at->format('Y-m-d H:i') }}</td>
                                <td>
                                    {{ $ride->workout?->tr('title') ?? ($ride->title ?: __('admin.riders.free_ride')) }}
                                    @if ($ride->is_indoor)<span class="pill pill-gray" style="font-size:11px">{{ __('admin.reports.indoor') }}</span>@endif
                                </td>
                                <td dir="ltr">{{ $ride->distanceKm() }} km</td>
                                <td dir="ltr">{{ format_duration($ride->moving_seconds) }}</td>
                                <td dir="ltr">{{ $ride->avg_speed_kmh ?? '—' }}</td>
                                <td dir="ltr">{{ $ride->avg_power ?? '—' }}@if ($ride->avg_power && $isEst){!! $est !!}@endif</td>
                                <td dir="ltr">{{ $ride->best_20min_power ?? '—' }}@if ($ride->best_20min_power && $isEst){!! $est !!}@endif</td>
                                <td dir="ltr">{{ $ride->avg_hr ?? '—' }}</td>
                                <td dir="ltr">{{ $ride->avg_cadence ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
