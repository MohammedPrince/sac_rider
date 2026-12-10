{{-- Period (and group) filter, shared by the report pages. --}}
<section class="panel no-print">
    <form method="GET" class="panel-body filter-bar" style="flex-wrap:wrap;align-items:flex-end">
        <div class="form-group" style="margin:0">
            <label for="from">{{ __('admin.reports.from') }}</label>
            <input class="form-control" type="date" id="from" name="from" value="{{ $from->toDateString() }}" max="{{ now()->toDateString() }}">
        </div>
        <div class="form-group" style="margin:0">
            <label for="to">{{ __('admin.reports.to') }}</label>
            <input class="form-control" type="date" id="to" name="to" value="{{ $to->toDateString() }}" max="{{ now()->toDateString() }}">
        </div>
        @isset($groups)
            <div class="form-group" style="margin:0">
                <label for="group_id">{{ __('admin.reports.group') }}</label>
                <select class="form-control" id="group_id" name="group_id">
                    <option value="">{{ __('admin.reports.all_riders') }}</option>
                    @foreach ($groups as $group)
                        <option value="{{ $group->id }}" @selected($groupId === $group->id)>{{ $group->tr('name') }}</option>
                    @endforeach
                </select>
            </div>
        @endisset
        @isset($sort)<input type="hidden" name="sort" value="{{ $sort }}">@endisset
        <button type="submit" class="btn btn-primary">{{ __('admin.reports.apply') }}</button>
        <div style="display:flex;gap:6px;flex-wrap:wrap">
            @foreach ([4, 12, 26, 52] as $w)
                <a class="btn btn-secondary btn-sm" href="{{ request()->fullUrlWithQuery(['from' => now()->subWeeks($w)->addDay()->toDateString(), 'to' => now()->toDateString()]) }}">{{ __('admin.reports.last_weeks', ['count' => $w]) }}</a>
            @endforeach
        </div>
    </form>
</section>
