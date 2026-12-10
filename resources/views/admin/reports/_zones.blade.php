{{-- Time in the 6 power zones. $zones from ReportRepository::zones(). --}}
@php $zoneTotal = collect($zones)->sum('seconds'); @endphp
@if ($zoneTotal === 0)
    <p class="empty">{{ __('admin.reports.no_zone_data') }}</p>
@else
    <div class="panel-body">
        <div class="zone-strip" role="img" aria-label="{{ __('admin.reports.time_in_zones') }}">
            @foreach ($zones as $z)
                @if ($z['pct'] > 0)<span class="{{ $z['zone'] }}" style="width:{{ $z['pct'] }}%" title="{{ __('admin.reports.zone_names.' . $z['zone']) }}: {{ $z['pct'] }}%"></span>@endif
            @endforeach
        </div>
        <div class="zone-legend">
            @foreach ($zones as $z)
                <span><i class="{{ $z['zone'] }}"></i>{{ __('admin.reports.zone_names.' . $z['zone']) }} · <b dir="ltr">{{ $z['pct'] }}%</b> <span class="muted" dir="ltr">({{ format_duration($z['seconds']) }})</span></span>
            @endforeach
        </div>
        <p class="hint" style="margin:12px 0 0">{{ __('admin.reports.zones_hint') }}</p>
    </div>
@endif
