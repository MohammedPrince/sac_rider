@extends('admin.layouts.app')
@section('title', $workout ? __('admin.workouts.edit') : __('admin.workouts.new'))
@section('eyebrow', __('admin.workouts.eyebrow'))
@section('page-title', $workout ? $workout->tr('title') : __('admin.workouts.new'))
@section('page-description', __('admin.workouts.builder_hint'))
@section('page-actions')
    <a href="{{ route('admin.workouts.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    <button type="submit" form="workout-form" class="btn btn-primary">{{ $workout ? __('admin.common.save_changes') : __('admin.common.create') }}</button>
@endsection
@section('content')
    <form method="POST" id="workout-form" action="{{ $workout ? route('admin.workouts.update', $workout->id) : route('admin.workouts.store') }}" class="grid-2">
        @csrf
        @if ($workout) @method('PUT') @endif
        <input type="hidden" name="steps_json" value="{{ old('steps_json', json_encode($workout->steps ?? [])) }}">

        <div class="stack">
            <section class="panel">
                <div class="panel-heading"><h2>{{ __('admin.workouts.details') }}</h2></div>
                <div class="panel-body form-grid">
                    <div class="form-group"><label for="title_en">{{ __('admin.workouts.title_en') }} *</label><input class="form-control" id="title_en" name="title_en" placeholder="{{ __('admin.placeholders.workout_title_en') }}" dir="ltr" required maxlength="150" value="{{ old('title_en', $workout->title_en ?? '') }}">@error('title_en')<small class="text-danger">{{ $message }}</small>@enderror</div>
                    <div class="form-group"><label for="title_ar">{{ __('admin.workouts.title_ar') }} *</label><input class="form-control" id="title_ar" name="title_ar" placeholder="{{ __('admin.placeholders.workout_title_ar') }}" dir="rtl" lang="ar" required maxlength="150" value="{{ old('title_ar', $workout->title_ar ?? '') }}">@error('title_ar')<small class="text-danger">{{ $message }}</small>@enderror</div>
                    <div class="form-group"><label for="type">{{ __('admin.workouts.type') }}</label>
                        <select class="form-control" id="type" name="type">
                            @foreach (\App\Support\Training::WORKOUT_TYPES as $t)<option value="{{ $t }}" @selected(old('type', $workout->type ?? 'endurance') === $t)>{{ __('admin.types.' . $t) }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group"><label for="visibility">{{ __('admin.workouts.visibility') }}</label>
                        <select class="form-control" id="visibility" name="visibility">
                            @foreach (\App\Support\Training::VISIBILITIES as $v)<option value="{{ $v }}" @selected(old('visibility', $workout->visibility ?? 'members') === $v)>{{ __('admin.visibility.' . $v) }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group"><label for="description_en">{{ __('admin.workouts.desc_en') }}</label><textarea class="form-control" id="description_en" name="description_en" placeholder="{{ __('admin.placeholders.workout_desc_en') }}" dir="ltr" maxlength="3000">{{ old('description_en', $workout->description_en ?? '') }}</textarea></div>
                    <div class="form-group"><label for="description_ar">{{ __('admin.workouts.desc_ar') }}</label><textarea class="form-control" id="description_ar" name="description_ar" placeholder="{{ __('admin.placeholders.workout_desc_ar') }}" dir="rtl" lang="ar" maxlength="3000">{{ old('description_ar', $workout->description_ar ?? '') }}</textarea></div>
                    <div class="form-group"><label for="is_active">{{ __('admin.common.status') }}</label>
                        <select class="form-control" id="is_active" name="is_active">
                            <option value="1" @selected((string) old('is_active', (int) ($workout->is_active ?? true)) === '1')>{{ __('admin.common.active') }}</option>
                            <option value="0" @selected((string) old('is_active', (int) ($workout->is_active ?? true)) === '0')>{{ __('admin.common.inactive') }}</option>
                        </select>
                    </div>
                </div>
            </section>

            <section class="panel" id="workout-builder">
                <div class="panel-heading">
                    <div><h2>{{ __('admin.workouts.steps') }}</h2><p>{{ __('admin.workouts.builder_hint') }}</p></div>
                    <strong>{{ __('admin.workouts.total') }}: <span data-total dir="ltr">0:00</span></strong>
                </div>
                <div class="panel-body stack">
                    <div class="profile-chart" data-chart></div>
                    @error('steps')<div class="alert alert-danger">{{ $message }}</div>@enderror
                    <div class="steps-list" data-steps></div>
                    <div class="builder-actions">
                        @foreach (['warmup', 'interval', 'recovery', 'cooldown', 'free'] as $kind)
                            <button type="button" class="btn btn-dashed btn-sm" data-add="{{ $kind }}">+ {{ __('admin.kinds.' . $kind) }}</button>
                        @endforeach
                        <button type="button" class="btn btn-dashed btn-sm" data-add="repeat">{{ __('admin.workouts.add_repeat') }}</button>
                    </div>
                </div>
            </section>
        </div>

        <div class="stack">
            <section class="preview-card" data-preview>
                <h3>{{ __('admin.workouts.rider_preview') }}</h3>
                <p class="muted">{{ __('admin.workouts.rider_preview_hint', ['ftp' => 155]) }}</p>
                <div class="preview-item"><p>{{ __('admin.workouts.phone_only') }}</p><strong data-phone></strong></div>
                <div class="preview-item"><p>{{ __('admin.workouts.hr_strap') }}</p><strong data-hr></strong></div>
                <div class="preview-item"><p>{{ __('admin.workouts.power') }}</p><strong data-power dir="ltr"></strong></div>
            </section>

            @if ($workout)
                <section class="panel">
                    <div class="panel-heading"><h2>{{ __('admin.workouts.used_in_plans') }}</h2></div>
                    @php $plans = $workout->planItems->pluck('plan')->filter()->unique('id'); @endphp
                    @forelse ($plans as $plan)
                        <div style="padding:10px 20px;border-bottom:1px solid #EEF2F6"><a href="{{ route('admin.plans.show', $plan->id) }}">{{ $plan->tr('title') }}</a></div>
                    @empty
                        <p class="empty">{{ __('admin.workouts.not_in_plans') }}</p>
                    @endforelse
                </section>
            @endif
        </div>
    </form>
@endsection
@push('scripts')
    @php
        $builderConfig = [
            'exampleFtp' => 155,
            'kinds' => __('admin.kinds'),
            'labels' => [
                'kind' => __('admin.workouts.kind'),
                'minutes' => __('admin.workouts.minutes'),
                'low' => __('admin.workouts.low'),
                'high' => __('admin.workouts.high'),
                'cue_en' => __('admin.workouts.cue_en'),
                'cue_ar' => __('admin.workouts.cue_ar'),
                'cue_en_placeholder' => __('admin.placeholders.cue_en'),
                'cue_ar_placeholder' => __('admin.placeholders.cue_ar'),
                'move_up' => __('admin.workouts.move_up'),
                'move_down' => __('admin.workouts.move_down'),
                'remove' => __('admin.workouts.remove'),
                'repeat' => __('admin.workouts.repeat'),
                'times' => __('admin.workouts.times'),
                'add_in_repeat' => __('admin.workouts.add_in_repeat'),
                'effort' => __('admin.workouts.effort'),
                'of_threshold_hr' => __('admin.workouts.of_threshold_hr'),
                'preview_label' => __('admin.workouts.steps'),
            ],
        ];
    @endphp
    <script>
        window.SAC_BUILDER = @json($builderConfig);
    </script>
    <script src="{{ asset_v('assets/admin/js/workout-builder.js') }}" defer></script>
@endpush
