@extends('admin.layouts.app')
@section('title', __('admin.workouts.title'))
@section('eyebrow', __('admin.workouts.eyebrow'))
@section('page-title', __('admin.workouts.title'))
@section('page-description', __('admin.workouts.description'))
@section('page-actions')
    @if (auth('admin')->user()->canEdit())
        <a href="{{ route('admin.workouts.create') }}" class="btn btn-primary">{{ __('admin.workouts.add') }}</a>
    @endif
@endsection
@section('content')
    <form method="GET" action="{{ route('admin.workouts.index') }}" class="filter-bar">
        <select class="form-control" name="type" aria-label="{{ __('admin.workouts.type') }}" onchange="this.form.submit()">
            <option value="">{{ __('admin.common.all') }}</option>
            @foreach (\App\Support\Training::WORKOUT_TYPES as $t)<option value="{{ $t }}" @selected($type === $t)>{{ __('admin.types.' . $t) }}</option>@endforeach
        </select>
        <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="{{ __('admin.workouts.search_placeholder') }}" aria-label="{{ __('admin.common.search') }}">
        <button class="btn btn-secondary" type="submit">{{ __('admin.common.search') }}</button>
    </form>

    <section class="panel">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.workouts.title') }}</th>
                        <th>{{ __('admin.workouts.type') }}</th>
                        <th>{{ __('admin.workouts.duration') }}</th>
                        <th>{{ __('admin.workouts.visibility') }}</th>
                        <th>{{ __('admin.workouts.used_in') }}</th>
                        <th>{{ __('admin.common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($workouts as $workout)
                        <tr>
                            <td><strong>{{ $workout->tr('title') }}</strong></td>
                            <td><span class="pill pill-blue">{{ __('admin.types.' . $workout->type) }}</span></td>
                            <td dir="ltr">{{ format_duration($workout->total_seconds) }}</td>
                            <td class="muted">{{ __('admin.visibility.' . $workout->visibility) }}</td>
                            <td>{{ $workout->plan_items_count }}</td>
                            <td><span class="pill {{ $workout->is_active ? 'pill-green' : 'pill-gray' }}">{{ $workout->is_active ? __('admin.common.active') : __('admin.common.inactive') }}</span></td>
                            <td>
                                @if (auth('admin')->user()->canEdit())
                                    <div class="row-actions">
                                        <form method="POST" action="{{ route('admin.workouts.duplicate', $workout->id) }}">
                                            @csrf
                                            <button class="btn btn-secondary btn-sm" type="submit">{{ __('admin.common.duplicate') }}</button>
                                        </form>
                                        @include('admin.partials.edit-link', ['href' => route('admin.workouts.edit', $workout->id)])
                                        @include('admin.partials.delete-button', ['action' => route('admin.workouts.destroy', $workout->id)])
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">{{ __('admin.workouts.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $workouts])
    </section>
@endsection
