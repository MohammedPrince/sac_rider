@extends('admin.layouts.app')
@section('title', __('admin.groups.title'))
@section('eyebrow', __('admin.groups.eyebrow'))
@section('page-title', __('admin.groups.title'))
@section('page-description', __('admin.groups.description'))
@section('page-actions')
    @if (auth('admin')->user()->canEdit())
        <a href="{{ route('admin.groups.create') }}" class="btn btn-primary">{{ __('admin.groups.add') }}</a>
    @endif
@endsection
@section('content')
    <section class="panel">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.groups.name') }}</th>
                        <th>{{ __('admin.groups.coach') }}</th>
                        <th>{{ __('admin.groups.riders') }}</th>
                        <th>{{ __('admin.common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $group)
                        <tr>
                            <td><strong>{{ $group->tr('name') }}</strong>@if ($group->description)<br><span class="muted">{{ \Illuminate\Support\Str::limit($group->description, 80) }}</span>@endif</td>
                            <td>{{ $group->coach?->name ?? '—' }}</td>
                            <td>{{ $group->riders_count }}</td>
                            <td><span class="pill {{ $group->is_active ? 'pill-green' : 'pill-gray' }}">{{ $group->is_active ? __('admin.common.active') : __('admin.common.inactive') }}</span></td>
                            <td>
                                @if (auth('admin')->user()->canEdit())
                                    <div class="row-actions">
                                        @include('admin.partials.edit-link', ['href' => route('admin.groups.edit', $group->id)])
                                        @include('admin.partials.delete-button', ['action' => route('admin.groups.destroy', $group->id)])
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">{{ __('admin.groups.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $groups])
    </section>
@endsection
