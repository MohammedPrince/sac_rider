@extends('admin.layouts.app')
@section('title', __('admin.logs.title'))
@section('eyebrow', __('admin.logs.eyebrow'))
@section('page-title', __('admin.logs.title'))
@section('page-description', __('admin.logs.description'))
@section('content')
    <form method="GET" action="{{ route('admin.logs.index') }}" class="filter-bar">
        <select class="form-control" name="category" aria-label="{{ __('admin.logs.category') }}" onchange="this.form.submit()">
            <option value="">{{ __('admin.common.all') }}</option>
            @foreach (__('admin.logs.categories') as $key => $label)<option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>@endforeach
        </select>
        <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="{{ __('admin.logs.search_placeholder') }}" aria-label="{{ __('admin.common.search') }}">
        <button class="btn btn-secondary" type="submit">{{ __('admin.common.search') }}</button>
    </form>

    <section class="panel">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.logs.when') }}</th>
                        <th>{{ __('admin.logs.who') }}</th>
                        <th>{{ __('admin.logs.action') }}</th>
                        <th>{{ __('admin.logs.details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="muted" dir="ltr" style="white-space:nowrap">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                            <td>{{ $log->actor_name ?? __('admin.logs.system') }}</td>
                            <td><span class="pill pill-gray" dir="ltr">{{ $log->action }}</span></td>
                            <td dir="ltr" class="ltr">
                                {{ $log->description }}
                                @if (!empty($log->properties['changes']))
                                    <br><span class="muted">
                                        @foreach ($log->properties['changes'] as $field => $change)
                                            {{ $field }}: {{ \Illuminate\Support\Str::limit((string) $change['old'], 40) }} → {{ \Illuminate\Support\Str::limit((string) $change['new'], 40) }}@if (!$loop->last); @endif
                                        @endforeach
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">{{ __('admin.logs.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $logs])
    </section>
@endsection
