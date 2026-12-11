@extends('admin.layouts.app')
@section('title', __('admin.server.logs_title'))
@section('eyebrow', __('admin.server.eyebrow'))
@section('page-title', __('admin.server.logs_title'))
@section('page-description', __('admin.server.logs_description'))
@section('page-actions')
    <a href="{{ route('admin.server-tools.index') }}" class="btn btn-secondary">{{ __('admin.server.title') }}</a>
@endsection
@section('content')
    @if (!$files)
        <section class="panel"><p class="empty">{{ __('admin.server.no_logs') }}</p></section>
    @else
        <section class="panel">
            <form method="GET" action="{{ route('admin.server-tools.logs') }}" class="panel-body filter-bar">
                <select class="form-control" name="file" style="max-width:260px" aria-label="{{ __('admin.server.file') }}">
                    @foreach ($files as $f)
                        <option value="{{ $f['name'] }}" @selected($f['name'] === $file)>{{ $f['name'] }} ({{ format_bytes($f['size']) }})</option>
                    @endforeach
                </select>
                <select class="form-control" name="lines" style="max-width:150px" aria-label="{{ __('admin.server.lines') }}">
                    @foreach (\App\Http\Controllers\Admin\ServerToolsController::LOG_LINES as $n)
                        <option value="{{ $n }}" @selected($n === $lines)>{{ __('admin.server.last_lines', ['count' => $n]) }}</option>
                    @endforeach
                </select>
                <input class="form-control" style="flex:1;min-width:180px" name="q" value="{{ $search }}" dir="ltr" placeholder="{{ __('admin.server.search_log') }}" aria-label="{{ __('admin.server.search_log') }}">
                <button type="submit" class="btn btn-primary">{{ __('admin.server.show') }}</button>
                @if ($file)
                    <a class="btn btn-secondary" href="{{ route('admin.server-tools.logs.download', ['file' => $file]) }}">{{ __('admin.server.download') }}</a>
                @endif
            </form>
        </section>

        <section class="panel">
            <div class="panel-heading">
                <h2 dir="ltr">{{ $file }}</h2>
                @if ($file)
                    <form method="POST" action="{{ route('admin.server-tools.logs.clear') }}" data-confirm="{{ __('admin.server.confirm_clear_log', ['file' => $file]) }}">
                        @csrf @method('DELETE')
                        <input type="hidden" name="file" value="{{ $file }}">
                        <button type="submit" class="btn btn-danger btn-sm">{{ __('admin.server.clear_log') }}</button>
                    </form>
                @endif
            </div>
            <div class="panel-body">
                @if ($entries)
                    <pre class="console tall" dir="ltr" id="log-view">@foreach ($entries as $line)<span class="{{ preg_match('/\.(ERROR|CRITICAL|ALERT|EMERGENCY):/', $line) ? 'log-error' : (preg_match('/\.WARNING:/', $line) ? 'log-warning' : (preg_match('/\.(INFO|NOTICE):/', $line) ? 'log-info' : '')) }}">{{ $line }}</span>
@endforeach</pre>
                    <script>(function(){var v=document.getElementById('log-view');if(v)v.scrollTop=v.scrollHeight;})();</script>
                @else
                    <p class="empty" style="margin:0">{{ $search ? __('admin.server.no_matches') : __('admin.server.log_empty') }}</p>
                @endif
            </div>
        </section>
    @endif
@endsection
