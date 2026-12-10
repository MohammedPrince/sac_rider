@extends('admin.layouts.app')
@section('title', __('admin.plans.title'))
@section('eyebrow', __('admin.plans.eyebrow'))
@section('page-title', __('admin.plans.title'))
@section('page-description', __('admin.plans.description'))
@section('page-actions')
    @if (auth('admin')->user()->canEdit())
        <a href="{{ route('admin.plans.create') }}" class="btn btn-primary">{{ __('admin.plans.add') }}</a>
    @endif
@endsection
@section('content')
    <section class="panel">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>{{ __('admin.plans.name') }}</th>
                        <th>{{ __('admin.plans.level') }}</th>
                        <th>{{ __('admin.plans.weeks') }}</th>
                        <th>{{ __('admin.plans.sessions') }}</th>
                        <th>{{ __('admin.plans.equipment') }}</th>
                        <th>{{ __('admin.plans.visibility') }}</th>
                        <th>{{ __('admin.plans.assignments') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($plans as $plan)
                        <tr>
                            <td><a href="{{ route('admin.plans.show', $plan->id) }}"><strong>{{ $plan->tr('title') }}</strong></a>
                                @unless ($plan->is_active)<span class="pill pill-gray">{{ __('admin.common.inactive') }}</span>@endunless</td>
                            <td>{{ __('admin.levels.' . $plan->level) }}</td>
                            <td>{{ $plan->weeks }}</td>
                            <td>{{ $plan->items_count }}</td>
                            <td class="muted">{{ __('admin.equipment.' . $plan->equipment) }}</td>
                            <td class="muted">{{ __('admin.visibility.' . $plan->visibility) }}</td>
                            <td>{{ $plan->assignments_count }}</td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('admin.plans.show', $plan->id) }}" class="btn btn-secondary btn-sm">{{ __('admin.common.view') }}</a>
                                    @if (auth('admin')->user()->canEdit())
                                        @include('admin.partials.edit-link', ['href' => route('admin.plans.edit', $plan->id)])
                                        @include('admin.partials.delete-button', ['action' => route('admin.plans.destroy', $plan->id)])
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="empty">{{ __('admin.plans.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.partials.pagination', ['paginator' => $plans])
    </section>
@endsection
