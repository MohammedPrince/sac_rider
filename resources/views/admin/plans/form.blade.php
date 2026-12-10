@extends('admin.layouts.app')
@section('title', $plan ? __('admin.plans.edit') : __('admin.plans.new'))
@section('eyebrow', __('admin.plans.eyebrow'))
@section('page-title', $plan ? $plan->tr('title') : __('admin.plans.new'))
@section('page-actions')
    <a href="{{ $plan ? route('admin.plans.show', $plan->id) : route('admin.plans.index') }}" class="btn btn-secondary">{{ __('admin.common.cancel') }}</a>
    <button type="submit" form="plan-form" class="btn btn-primary">{{ $plan ? __('admin.common.save_changes') : __('admin.common.create') }}</button>
@endsection
@section('content')
    @php
        $grid = old('grid', $grid);
        $max = \App\Models\Plan::MAX_WEEKS;
    @endphp
    <form method="POST" id="plan-form" action="{{ $plan ? route('admin.plans.update', $plan->id) : route('admin.plans.store') }}" class="stack">
        @csrf
        @if ($plan) @method('PUT') @endif

        <section class="panel">
            <div class="panel-body form-grid">
                <div class="form-group"><label for="title_en">{{ __('admin.plans.title_en') }} *</label><input class="form-control" id="title_en" name="title_en" placeholder="{{ __('admin.placeholders.plan_title_en') }}" dir="ltr" required maxlength="150" value="{{ old('title_en', $plan->title_en ?? '') }}">@error('title_en')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="title_ar">{{ __('admin.plans.title_ar') }} *</label><input class="form-control" id="title_ar" name="title_ar" placeholder="{{ __('admin.placeholders.plan_title_ar') }}" dir="rtl" lang="ar" required maxlength="150" value="{{ old('title_ar', $plan->title_ar ?? '') }}">@error('title_ar')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="description_en">{{ __('admin.plans.desc_en') }}</label><textarea class="form-control" id="description_en" name="description_en" placeholder="{{ __('admin.placeholders.plan_desc_en') }}" dir="ltr" maxlength="3000">{{ old('description_en', $plan->description_en ?? '') }}</textarea></div>
                <div class="form-group"><label for="description_ar">{{ __('admin.plans.desc_ar') }}</label><textarea class="form-control" id="description_ar" name="description_ar" placeholder="{{ __('admin.placeholders.plan_desc_ar') }}" dir="rtl" lang="ar" maxlength="3000">{{ old('description_ar', $plan->description_ar ?? '') }}</textarea></div>
                <div class="form-group"><label for="level">{{ __('admin.plans.level') }}</label>
                    <select class="form-control" id="level" name="level">
                        @foreach (\App\Support\Training::LEVELS as $l)<option value="{{ $l }}" @selected(old('level', $plan->level ?? 'beginner') === $l)>{{ __('admin.levels.' . $l) }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="weeks">{{ __('admin.plans.weeks') }} (1–{{ $max }})</label><input class="form-control" type="number" min="1" max="{{ $max }}" id="weeks" name="weeks" placeholder="{{ __('admin.placeholders.weeks') }}" dir="ltr" required data-plan-weeks value="{{ old('weeks', $plan->weeks ?? 8) }}">@error('weeks')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="form-group"><label for="rides_per_week">{{ __('admin.plans.rides_per_week') }}</label><input class="form-control" id="rides_per_week" name="rides_per_week" maxlength="20" dir="ltr" placeholder="{{ __('admin.plans.rides_per_week_hint') }}" value="{{ old('rides_per_week', $plan->rides_per_week ?? '') }}"></div>
                <div class="form-group"><label for="equipment">{{ __('admin.plans.equipment') }}</label>
                    <select class="form-control" id="equipment" name="equipment">
                        @foreach (\App\Support\Training::EQUIPMENT as $e)<option value="{{ $e }}" @selected(old('equipment', $plan->equipment ?? 'phone') === $e)>{{ __('admin.equipment.' . $e) }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="visibility">{{ __('admin.plans.visibility') }}</label>
                    <select class="form-control" id="visibility" name="visibility">
                        @foreach (\App\Support\Training::VISIBILITIES as $v)<option value="{{ $v }}" @selected(old('visibility', $plan->visibility ?? 'public') === $v)>{{ __('admin.visibility.' . $v) }}</option>@endforeach
                    </select>
                </div>
                <div class="form-group"><label for="is_active">{{ __('admin.common.status') }}</label>
                    <select class="form-control" id="is_active" name="is_active">
                        <option value="1" @selected((string) old('is_active', (int) ($plan->is_active ?? true)) === '1')>{{ __('admin.common.active') }}</option>
                        <option value="0" @selected((string) old('is_active', (int) ($plan->is_active ?? true)) === '0')>{{ __('admin.common.inactive') }}</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><div><h2>{{ __('admin.plans.calendar') }}</h2><p>{{ __('admin.plans.calendar_hint') }}</p></div></div>
            <div class="table-responsive" style="padding:8px">
                <table class="plan-grid">
                    <thead>
                        <tr>
                            <th></th>
                            @foreach (__('admin.days') as $day => $label)<th>{{ $label }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @for ($w = 1; $w <= $max; $w++)
                            <tr data-week-row="{{ $w }}">
                                <th class="week">{{ __('admin.plans.week', ['n' => $w]) }}</th>
                                @for ($d = 1; $d <= 7; $d++)
                                    <td>
                                        <select name="grid[{{ $w }}][{{ $d }}]" aria-label="{{ __('admin.plans.week', ['n' => $w]) }} · {{ __('admin.days.' . $d) }}">
                                            <option value="">{{ __('admin.plans.rest') }}</option>
                                            @foreach ($workouts->groupBy('type') as $type => $items)
                                                <optgroup label="{{ __('admin.types.' . $type) }}">
                                                    @foreach ($items as $workout)
                                                        <option value="{{ $workout->id }}" @selected((int) ($grid[$w][$d] ?? 0) === $workout->id)>{{ $workout->tr('title') }} ({{ format_duration($workout->total_seconds) }})</option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                    </td>
                                @endfor
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </section>
    </form>
@endsection
