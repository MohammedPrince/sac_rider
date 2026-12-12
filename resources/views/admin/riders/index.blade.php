@extends('admin.layouts.app')
@section('title', __('admin.riders.title'))
@section('eyebrow', __('admin.riders.eyebrow'))
@section('page-title', __('admin.riders.title'))
@section('page-description', __('admin.riders.description'))
@section('page-actions')
    @if (auth('admin')->user()->canEdit())
        @if (auth('admin')->user()->isSuperAdmin())
            <a href="{{ route('admin.riders.import') }}" class="btn btn-secondary">{{ __('admin.riders_import.title') }}</a>
        @endif
        <a href="{{ route('admin.riders.create') }}" class="btn btn-primary">{{ __('admin.riders.add') }}</a>
    @endif
@endsection
@section('content')
    @php $bulk = auth('admin')->user()->isSuperAdmin() && $riders->count() > 0; @endphp
    <div class="filter-bar">
        <nav class="tabs" aria-label="{{ __('admin.common.status') }}">
            <a href="{{ route('admin.riders.index', array_filter(['q' => $search])) }}" class="{{ $status ? '' : 'active' }}">{{ __('admin.common.all') }}<span>{{ array_sum($counts) }}</span></a>
            @foreach ($counts as $key => $count)
                <a href="{{ route('admin.riders.index', array_filter(['status' => $key, 'q' => $search])) }}" class="{{ $status === $key ? 'active' : '' }}">{{ __('admin.statuses.' . $key) }}<span>{{ $count }}</span></a>
            @endforeach
        </nav>
        <form method="GET" action="{{ route('admin.riders.index') }}" class="filter-bar" style="margin-inline-start:auto">
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="{{ __('admin.riders.search_placeholder') }}" aria-label="{{ __('admin.common.search') }}">
            <button class="btn btn-secondary" type="submit">{{ __('admin.common.search') }}</button>
        </form>
    </div>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>{{ __('admin.riders.list') }}</h2>
                <p>{{ __('admin.riders.count', ['count' => $riders->total()]) }}</p>
            </div>
            @if ($bulk)
                {{-- The row checkboxes belong to this form (form="bulk-delete"): the rows hold their own forms. --}}
                <form id="bulk-delete" method="POST" action="{{ route('admin.riders.destroy-many') }}" class="bulk-bar" data-confirm="{{ __('admin.riders.confirm_bulk_delete') }}" data-bulk>
                    @csrf @method('DELETE')
                    <span class="muted" data-bulk-count data-template="{{ __('admin.riders.selected_count', ['count' => '#']) }}" hidden></span>
                    <button type="submit" class="btn btn-danger btn-sm" data-bulk-submit disabled>{{ __('admin.riders.delete_selected') }}</button>
                </form>
            @endif
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        @if ($bulk)
                            <th class="check-col"><input type="checkbox" data-bulk-all aria-label="{{ __('admin.riders.select_all') }}"></th>
                        @endif
                        <th>{{ __('admin.riders.name') }}</th>
                        <th>{{ __('admin.riders.phone') }}</th>
                        <th>{{ __('admin.riders.city') }}</th>
                        <th>{{ __('admin.riders.ftp') }}</th>
                        <th>{{ __('admin.riders.rides') }}</th>
                        <th>{{ __('admin.common.status') }}</th>
                        <th>{{ __('admin.riders.joined') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riders as $rider)
                        <tr>
                            @if ($bulk)
                                <td class="check-col"><input type="checkbox" name="ids[]" value="{{ $rider->id }}" form="bulk-delete" data-bulk-item aria-label="{{ __('admin.riders.select_rider', ['name' => $rider->full_name]) }}"></td>
                            @endif
                            <td><a href="{{ route('admin.riders.show', $rider->id) }}"><strong>{{ $rider->full_name }}</strong></a></td>
                            <td dir="ltr" class="ltr">{{ $rider->phone }}</td>
                            <td>{{ $rider->city ?: '—' }}</td>
                            <td dir="ltr">{{ $rider->ftp_watts ? $rider->ftp_watts . ' W' : '—' }}</td>
                            <td>{{ $rider->rides_count }}</td>
                            <td>
                                @include('admin.partials.status-pill', ['status' => $rider->status])
                                @unless ($rider->app_enabled)<span class="pill pill-red">{{ __('admin.riders.app_off_pill') }}</span>@endunless
                            </td>
                            <td class="muted">{{ $rider->created_at->format('Y-m-d') }}</td>
                            <td>
                                <div class="row-actions">
                                    @if ($rider->status === 'pending' && auth('admin')->user()->canEdit())
                                        <form method="POST" action="{{ route('admin.riders.status', $rider->id) }}">
                                            @csrf
                                            <input type="hidden" name="action" value="approve">
                                            <button class="btn btn-success btn-sm" type="submit">{{ __('admin.riders.approve') }}</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.riders.show', $rider->id) }}" class="btn btn-secondary btn-sm">{{ __('admin.common.view') }}</a>
                                    @if (auth('admin')->user()->canEdit() && in_array($rider->status, ['approved', 'suspended'], true))
                                        @php $suspended = $rider->status === 'suspended'; @endphp
                                        <form method="POST" action="{{ route('admin.riders.status', $rider->id) }}" data-confirm="{{ __('admin.riders.confirm_status') }}">
                                            @csrf
                                            <input type="hidden" name="action" value="{{ $suspended ? 'reactivate' : 'suspend' }}">
                                            <button class="btn {{ $suspended ? 'btn-success' : 'btn-warning' }} btn-sm" type="submit">{{ __('admin.riders.' . ($suspended ? 'reactivate' : 'suspend')) }}</button>
                                        </form>
                                    @endif
                                    @if (auth('admin')->user()->isSuperAdmin())
                                        <form method="POST" action="{{ route('admin.riders.destroy', $rider->id) }}" data-confirm="{{ __('admin.riders.confirm_delete_rider', ['name' => $rider->full_name]) }}">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-danger btn-sm" type="submit">{{ __('admin.common.delete') }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $bulk ? 9 : 8 }}" class="empty">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $riders])
    </section>
@endsection
