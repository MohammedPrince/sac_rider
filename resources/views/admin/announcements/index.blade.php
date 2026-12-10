@extends('admin.layouts.app')
@section('title', __('admin.announcements.title'))
@section('eyebrow', __('admin.announcements.eyebrow'))
@section('page-title', __('admin.announcements.title'))
@section('page-description', __('admin.announcements.description'))
@section('page-actions')
    @if (auth('admin')->user()->canEdit())
        <a href="{{ route('admin.announcements.create') }}" class="btn btn-primary">{{ __('admin.announcements.add') }}</a>
    @endif
@endsection
@section('content')
    <section class="panel">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.announcements.name') }}</th>
                        <th>{{ __('admin.announcements.event_at') }}</th>
                        <th>{{ __('admin.announcements.location') }}</th>
                        <th>{{ __('admin.announcements.audience') }}</th>
                        <th>{{ __('admin.common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($announcements as $announcement)
                        <tr>
                            <td><strong>{{ $announcement->tr('title') }}</strong></td>
                            <td dir="ltr" class="ltr">{{ $announcement->event_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>{{ $announcement->location ?: '—' }}</td>
                            <td>{{ $announcement->group?->tr('name') ?? __('admin.announcements.whole_club') }}</td>
                            <td>
                                <span class="pill {{ $announcement->is_published ? 'pill-green' : 'pill-gray' }}">{{ $announcement->is_published ? __('admin.common.published') : __('admin.common.draft') }}</span>
                                @if ($announcement->last_pushed_at)
                                    <br><small class="muted">{{ __('admin.announcements.pushed_at', ['when' => \Illuminate\Support\Carbon::parse($announcement->last_pushed_at)->diffForHumans()]) }}</small>
                                @endif
                            </td>
                            <td>
                                @if (auth('admin')->user()->canEdit())
                                    <div class="row-actions">
                                        @if ($announcement->is_published)
                                            <form method="POST" action="{{ route('admin.announcements.push', $announcement->id) }}" data-confirm="{{ __('admin.announcements.confirm_push') }}">
                                                @csrf
                                                <button type="submit" class="btn btn-secondary btn-sm">{{ __('admin.announcements.push') }}</button>
                                            </form>
                                        @endif
                                        @include('admin.partials.edit-link', ['href' => route('admin.announcements.edit', $announcement->id)])
                                        @include('admin.partials.delete-button', ['action' => route('admin.announcements.destroy', $announcement->id)])
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">{{ __('admin.announcements.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $announcements])
    </section>
@endsection
