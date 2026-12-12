@extends('admin.layouts.app')
@section('title', __('admin.riders_import.title'))
@section('eyebrow', __('admin.riders.eyebrow'))
@section('page-title', __('admin.riders_import.title'))
@section('page-description', __('admin.riders_import.description'))
@section('page-actions')
    <a href="{{ route('admin.riders.index') }}" class="btn btn-secondary">{{ __('admin.riders.title') }}</a>
@endsection
@section('content')
    @if ($result)
        <div class="alert {{ $result['saved'] ? 'alert-success' : 'alert-info' }}">{{ $result['message'] }}</div>

        <section class="panel">
            <div class="panel-heading"><h2>{{ $result['saved'] ? __('admin.riders_import.result') : __('admin.riders_import.preview') }}</h2></div>
            <div class="panel-body stat-row" style="display:flex;gap:24px;flex-wrap:wrap">
                <div><strong>{{ $result['created'] }}</strong> {{ __('admin.riders_import.created') }}</div>
                <div><strong>{{ $result['updated'] }}</strong> {{ __('admin.riders_import.updated') }}</div>
                <div><strong>{{ $result['unchanged'] }}</strong> {{ __('admin.riders_import.unchanged') }}</div>
                <div><strong>{{ count($result['skipped']) }}</strong> {{ __('admin.riders_import.skipped') }}</div>
            </div>
        </section>

        @foreach (['skipped' => 'reason', 'notes' => 'note'] as $list => $field)
            @if ($result[$list])
                <section class="panel">
                    <div class="panel-heading"><div><h2>{{ __('admin.riders_import.' . $list . '_title') }}</h2><p>{{ __('admin.riders_import.' . $list . '_hint') }}</p></div></div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>{{ __('admin.riders_import.line') }}</th><th>{{ __('admin.riders.name') }}</th><th>{{ __('admin.riders_import.' . $field) }}</th></tr></thead>
                            <tbody>
                                @foreach ($result[$list] as $item)
                                    <tr><td>{{ $item['row'] }}</td><td>{{ $item['member'] }}</td><td>{{ $item[$field] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif
        @endforeach

        @if ($result['abroad'])
            <section class="panel">
                <div class="panel-heading"><div><h2>{{ __('admin.riders_import.abroad_title') }}</h2><p>{{ __('admin.riders_import.abroad_hint') }}</p></div></div>
                <ul class="panel-body">
                    @foreach ($result['abroad'] as $name)<li>{{ $name }}</li>@endforeach
                </ul>
            </section>
        @endif
    @endif

    <section class="panel">
        <div class="panel-heading"><div><h2>{{ __('admin.riders_import.upload_title') }}</h2><p>{{ __('admin.riders_import.upload_hint') }}</p></div></div>
        <form method="POST" action="{{ route('admin.riders.import.store') }}" enctype="multipart/form-data" class="panel-body stack">
            @csrf
            <div class="form-group"><label for="file">{{ __('admin.riders_import.file') }} *</label>
                <input class="form-control" type="file" id="file" name="file" accept=".csv,text/csv" required>
                @error('file')<small class="text-danger">{{ $message }}</small>@enderror
            </div>
            <label style="display:flex;gap:8px;align-items:center;font-weight:500">
                <input type="hidden" name="check_only" value="0"><input type="checkbox" name="check_only" value="1" @checked(!$result || !$result['saved'] ? old('check_only', '1') === '1' : false)> {{ __('admin.riders_import.check_only') }}
            </label>
            <div><button type="submit" class="btn btn-primary">{{ __('admin.riders_import.run') }}</button></div>
        </form>
    </section>

    <section class="panel">
        <div class="panel-heading"><h2>{{ __('admin.riders_import.rules_title') }}</h2></div>
        <div class="panel-body">
            <p>{{ __('admin.riders_import.columns_read') }} <span dir="ltr">{{ implode(', ', $columns) }}</span></p>
            <ul>
                @foreach (__('admin.riders_import.rules') as $rule)<li>{{ $rule }}</li>@endforeach
            </ul>
        </div>
    </section>
@endsection