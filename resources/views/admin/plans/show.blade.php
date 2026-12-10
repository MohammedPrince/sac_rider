@extends('admin.layouts.app')
@section('title', $plan->tr('title'))
@section('eyebrow', __('admin.plans.eyebrow'))
@section('page-title', $plan->tr('title'))
@section('page-description')
    {{ __('admin.levels.' . $plan->level) }} · {{ $plan->weeks }} {{ __('admin.plans.weeks') }} · {{ __('admin.equipment.' . $plan->equipment) }}
    @if ($plan->rides_per_week) · <span dir="ltr">{{ $plan->rides_per_week }}</span> {{ __('admin.plans.rides_per_week') }} @endif
@endsection
@section('page-actions')
    <a href="{{ route('admin.plans.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    @if (auth('admin')->user()->canEdit())
        <a href="{{ route('admin.plans.edit', $plan->id) }}" class="btn btn-primary">{{ __('admin.common.edit') }}</a>
    @endif
@endsection
@section('content')
    @php
        $byDay = [];
        $weekTotals = [];
        foreach ($plan->items as $item) {
            $byDay[$item->week][$item->day] = $item;
            $weekTotals[$item->week] = ($weekTotals[$item->week] ?? 0) + (int) ($item->workout->total_seconds ?? 0);
        }
    @endphp

    @if ($plan->tr('description'))
        <p style="margin:0;max-width:820px;white-space:pre-line">{{ $plan->tr('description') }}</p>
    @endif

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.plans.calendar') }}</h2></div>
            <div class="table-responsive" style="padding:8px">
                <table class="plan-grid">
                    <thead>
                        <tr>
                            <th></th>
                            @foreach (__('admin.days') as $label)<th>{{ $label }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @for ($w = 1; $w <= $plan->weeks; $w++)
                            <tr>
                                <th class="week">{{ __('admin.plans.week', ['n' => $w]) }}<br><span class="muted" dir="ltr">{{ format_duration($weekTotals[$w] ?? 0) }}</span></th>
                                @for ($d = 1; $d <= 7; $d++)
                                    @php $item = $byDay[$w][$d] ?? null; @endphp
                                    <td>
                                        <div class="cal-cell {{ $item ? 'on' : '' }}">
                                            @if ($item && $item->workout)
                                                <strong>{{ $item->workout->tr('title') }}</strong>
                                                <span dir="ltr">{{ format_duration($item->workout->total_seconds) }}</span>
                                            @else
                                                {{ __('admin.plans.rest') }}
                                            @endif
                                        </div>
                                    </td>
                                @endfor
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </section>

        <div class="stack">
            @if (auth('admin')->user()->canEdit())
                <section class="panel">
                    <div class="panel-heading"><h2>{{ __('admin.plans.assign') }}</h2></div>
                    <form method="POST" action="{{ route('admin.plans.assign', $plan->id) }}" class="panel-body stack" style="gap:12px">
                        @csrf
                        <div class="form-group"><label for="target_type">{{ __('admin.plans.assign_to') }}</label>
                            <select class="form-control" id="target_type" name="target_type" data-assign-target>
                                <option value="rider" @selected(old('target_type') !== 'group')>{{ __('admin.plans.rider') }}</option>
                                <option value="group" @selected(old('target_type') === 'group')>{{ __('admin.plans.group') }}</option>
                            </select>
                        </div>
                        <div class="form-group" data-assign-field="rider"><label for="rider_id">{{ __('admin.plans.rider') }}</label>
                            <select class="form-control" id="rider_id" name="rider_id">
                                <option value="">—</option>
                                @foreach ($riders as $rider)<option value="{{ $rider->id }}" @selected((int) old('rider_id') === $rider->id)>{{ $rider->full_name }}</option>@endforeach
                            </select>
                            @error('rider_id')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-group" data-assign-field="group"><label for="group_id">{{ __('admin.plans.group') }}</label>
                            <select class="form-control" id="group_id" name="group_id">
                                <option value="">—</option>
                                @foreach ($groups as $group)<option value="{{ $group->id }}" @selected((int) old('group_id') === $group->id)>{{ $group->tr('name') }}</option>@endforeach
                            </select>
                            @error('group_id')<small class="text-danger">{{ $message }}</small>@enderror
                        </div>
                        <div class="form-group"><label for="start_date">{{ __('admin.plans.start_date') }}</label><input class="form-control" type="date" id="start_date" name="start_date" required value="{{ old('start_date', now()->next('Monday')->format('Y-m-d')) }}"></div>
                        <button type="submit" class="btn btn-primary">{{ __('admin.plans.assign') }}</button>
                    </form>
                </section>
            @endif

            <section class="panel">
                <div class="panel-heading"><h2>{{ __('admin.plans.assignments') }}</h2></div>
                @forelse ($plan->assignments as $assignment)
                    <div style="display:flex;align-items:center;gap:10px;padding:12px 20px;border-bottom:1px solid #EEF2F6">
                        <div style="flex:1;min-width:0">
                            @if ($assignment->rider)
                                <a href="{{ route('admin.riders.show', $assignment->rider_id) }}"><strong>{{ $assignment->rider->full_name }}</strong></a>
                            @elseif ($assignment->group)
                                <strong>{{ $assignment->group->tr('name') }}</strong> <span class="pill pill-blue">{{ __('admin.plans.group') }}</span>
                            @endif
                            <br><span class="muted">{{ __('admin.plans.start_date') }}: {{ $assignment->start_date->format('Y-m-d') }}
                                @if ($assignment->assigner) · {{ __('admin.plans.assigned_by', ['name' => $assignment->assigner->name]) }} @endif</span>
                        </div>
                        @if (auth('admin')->user()->canEdit())
                            @include('admin.partials.delete-button', ['action' => route('admin.plans.unassign', [$plan->id, $assignment->id]), 'label' => __('admin.plans.remove_assignment')])
                        @endif
                    </div>
                @empty
                    <p class="empty">{{ __('admin.plans.no_assignments') }}</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
