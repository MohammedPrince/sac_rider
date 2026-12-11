@extends('admin.layouts.app')
@section('title', __('admin.notifications.title'))
@section('eyebrow', __('admin.notifications.eyebrow'))
@section('page-title', __('admin.notifications.title'))
@section('page-description', __('admin.notifications.description'))
@section('page-actions')
    @if (auth('admin')->user()->canEdit())
        <a href="{{ route('admin.notifications.create') }}" class="btn btn-primary">{{ __('admin.notifications.add') }}</a>
    @endif
@endsection
@section('content')
    @if ($pushLogOnly)
        <p class="alert alert-warning" style="margin:0">{{ __('admin.notifications.push_log_only') }}
            @if (auth('admin')->user()->isSuperAdmin()) <a href="{{ route('admin.server-tools.index') }}#push">{{ __('admin.server.title') }}</a>@endif</p>
    @endif
    @if ($pushMissing)
        <p class="alert alert-warning" style="margin:0">{{ __('admin.notifications.push_not_configured') }}</p>
    @endif
    <section class="panel">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.notifications.name') }}</th>
                        <th>{{ __('admin.notifications.audience') }}</th>
                        <th>{{ __('admin.notifications.recipients') }}</th>
                        <th>{{ __('admin.notifications.read') }}</th>
                        <th>{{ __('admin.notifications.push') }}</th>
                        <th>{{ __('admin.notifications.sent_on') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notifications as $n)
                        <tr>
                            <td>
                                <a href="{{ route('admin.notifications.show', $n->id) }}"><strong>{{ $n->tr('title') }}</strong></a>
                                <br><span class="muted">{{ __('admin.notifications.types.' . $n->type) }}@if ($n->creator) · {{ $n->creator->name }}@endif</span>
                            </td>
                            <td>{{ $n->audience_label }}</td>
                            <td dir="ltr">{{ $n->recipients_count }}</td>
                            <td>
                                @php $pct = $n->recipients_count ? round($n->read_count / $n->recipients_count * 100) : 0; @endphp
                                <div class="meter"><span style="width:{{ $pct }}%"></span></div>
                                <small class="muted" dir="ltr">{{ $n->read_count }} · {{ $pct }}%</small>
                            </td>
                            <td>@include('admin.notifications._push-status', ['n' => $n])</td>
                            <td class="muted" dir="ltr">{{ $n->created_at->format('Y-m-d H:i') }}</td>
                            <td>
                                @if (auth('admin')->user()->canEdit())
                                    <div class="row-actions">
                                        @include('admin.partials.delete-button', ['action' => route('admin.notifications.destroy', $n->id)])
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">{{ __('admin.notifications.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $notifications])
    </section>
@endsection
