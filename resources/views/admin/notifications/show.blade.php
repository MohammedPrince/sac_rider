@extends('admin.layouts.app')
@section('title', $notification->tr('title'))
@section('eyebrow', __('admin.notifications.eyebrow'))
@section('page-title', $notification->tr('title'))
@section('page-description')
    @include('admin.notifications._push-status', ['n' => $notification])
@endsection
@section('page-actions')
    <a href="{{ route('admin.notifications.index') }}" class="btn btn-secondary">{{ __('admin.common.back') }}</a>
    @if (auth('admin')->user()->canEdit() && in_array($notification->status, ['sent', 'failed'], true))
        <form method="POST" action="{{ route('admin.notifications.resend', $notification->id) }}" data-confirm="{{ __('admin.notifications.confirm_resend') }}">
            @csrf
            <button type="submit" class="btn btn-secondary">{{ __('admin.notifications.resend') }}</button>
        </form>
    @endif
@endsection
@section('content')
    <section class="stats">
        <div class="stat accent"><p>{{ __('admin.notifications.recipients') }}</p><strong dir="ltr">{{ $notification->recipients_count }}</strong></div>
        <div class="stat"><p>{{ __('admin.notifications.read') }}</p><strong dir="ltr">{{ $notification->read_count }}</strong><small dir="ltr">{{ $notification->recipients_count ? round($notification->read_count / $notification->recipients_count * 100) : 0 }}%</small></div>
        <div class="stat"><p>{{ __('admin.notifications.phones') }}</p><strong dir="ltr">{{ $notification->devices_count }}</strong><small>{{ __('admin.notifications.phones_hint') }}</small></div>
        <div class="stat"><p>{{ __('admin.notifications.push_delivered') }}</p><strong dir="ltr">{{ $notification->push_sent }}</strong><small>{{ __('admin.notifications.push_failed', ['count' => $notification->push_failed]) }}</small></div>
    </section>

    <div class="grid-2">
        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.notifications.message') }}</h2></div>
            <div class="panel-body stack">
                <div class="push-preview" dir="ltr" lang="en">
                    <img src="{{ asset_v('assets/admin/images/logo.jpg') }}" alt="">
                    <div><strong>{{ $notification->title_en }}</strong>@if ($notification->body_en)<p>{{ $notification->body_en }}</p>@endif</div>
                </div>
                <div class="push-preview" dir="rtl" lang="ar">
                    <img src="{{ asset_v('assets/admin/images/logo.jpg') }}" alt="">
                    <div><strong>{{ $notification->title_ar }}</strong>@if ($notification->body_ar)<p>{{ $notification->body_ar }}</p>@endif</div>
                </div>
                <dl class="facts">
                    <div><dt>{{ __('admin.notifications.type') }}</dt><dd>{{ __('admin.notifications.types.' . $notification->type) }}</dd></div>
                    <div><dt>{{ __('admin.notifications.audience') }}</dt><dd>{{ $audience }}</dd></div>
                    <div><dt>{{ __('admin.notifications.sent_by') }}</dt><dd>{{ $notification->creator?->name ?? '—' }}</dd></div>
                    <div><dt>{{ __('admin.notifications.sent_on') }}</dt><dd dir="ltr">{{ $notification->created_at->format('Y-m-d H:i') }}</dd></div>
                    @if ($notification->announcement)
                        <div><dt>{{ __('admin.nav.announcements') }}</dt><dd><a href="{{ route('admin.announcements.edit', $notification->announcement_id) }}">{{ $notification->announcement->tr('title') }}</a></dd></div>
                    @endif
                    @if ($notification->link_url)
                        <div><dt>{{ __('admin.notifications.link_url') }}</dt><dd dir="ltr" class="ltr" style="word-break:break-all"><a href="{{ $notification->link_url }}" target="_blank" rel="noopener noreferrer">{{ $notification->link_url }}</a></dd></div>
                    @endif
                </dl>
                @if ($notification->status === 'queued')
                    <p class="hint" style="margin:0">{{ __('admin.notifications.queued_hint') }}</p>
                @endif
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading"><h2>{{ __('admin.notifications.recipients') }}</h2></div>
            @forelse ($recipients as $row)
                <div style="display:flex;align-items:center;gap:12px;padding:10px 20px;border-bottom:1px solid #EEF2F6">
                    <span class="avatar">{{ name_initials($row->rider?->full_name ?? '?') }}</span>
                    <div style="flex:1;min-width:0">
                        @if ($row->rider)
                            <a href="{{ route('admin.riders.show', $row->rider_id) }}"><strong>{{ $row->rider->full_name }}</strong></a>
                        @else
                            <span class="muted">—</span>
                        @endif
                    </div>
                    @if ($row->read_at)
                        <span class="pill pill-green" title="{{ $row->read_at->format('Y-m-d H:i') }}">{{ __('admin.notifications.read_at', ['when' => $row->read_at->diffForHumans()]) }}</span>
                    @else
                        <span class="pill pill-gray">{{ __('admin.notifications.unread') }}</span>
                    @endif
                </div>
            @empty
                <p class="empty">{{ __('admin.notifications.no_recipients') }}</p>
            @endforelse
            @include('admin.partials.pagination', ['paginator' => $recipients])
        </section>
    </div>
@endsection
