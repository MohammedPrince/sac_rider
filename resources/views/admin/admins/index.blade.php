@extends('admin.layouts.app')
@section('title', __('admin.admins.title'))
@section('eyebrow', __('admin.admins.eyebrow'))
@section('page-title', __('admin.admins.title'))
@section('page-description', __('admin.admins.description'))
@section('page-actions')
    <a href="{{ route('admin.admins.create') }}" class="btn btn-primary">{{ __('admin.admins.add') }}</a>
@endsection
@section('content')
    <section class="panel">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.admins.name') }}</th>
                        <th>{{ __('admin.admins.username') }}</th>
                        <th>{{ __('admin.admins.role') }}</th>
                        <th>{{ __('admin.common.status') }}</th>
                        <th>{{ __('admin.admins.last_login') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($admins as $admin)
                        <tr>
                            <td><strong>{{ $admin->name }}</strong>@if ($admin->email)<br><span class="muted" dir="ltr">{{ $admin->email }}</span>@endif</td>
                            <td dir="ltr" class="ltr">{{ $admin->username }}</td>
                            <td><span class="pill pill-blue">{{ __('admin.roles.' . $admin->role) }}</span></td>
                            <td><span class="pill {{ $admin->is_active ? 'pill-green' : 'pill-gray' }}">{{ $admin->is_active ? __('admin.common.active') : __('admin.common.inactive') }}</span></td>
                            <td class="muted">{{ $admin->last_login_at?->diffForHumans() ?? '—' }}</td>
                            <td>
                                <div class="row-actions">
                                    @include('admin.partials.edit-link', ['href' => route('admin.admins.edit', $admin->id)])
                                    @if ($admin->id !== auth('admin')->id())
                                        @include('admin.partials.delete-button', ['action' => route('admin.admins.destroy', $admin->id)])
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $admins])
    </section>
@endsection
