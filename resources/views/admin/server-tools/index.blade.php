@extends('admin.layouts.app')
@section('title', __('admin.server.title'))
@section('eyebrow', __('admin.server.eyebrow'))
@section('page-title', __('admin.server.title'))
@section('page-description', __('admin.server.description'))
@section('page-actions')
    <a href="{{ route('admin.server-tools.logs') }}" class="btn btn-secondary">{{ __('admin.server.logs_title') }}</a>
@endsection
@section('content')
    @php
        $o = $overview;
        $yes = fn(bool $ok, string $good, string $bad) => '<span class="pill ' . ($ok ? 'pill-green' : 'pill-red') . '">' . e($ok ? $good : $bad) . '</span>';
    @endphp

    {{-- Health --}}
    <section class="panel" id="health">
        <div class="panel-heading"><h2>{{ __('admin.server.health') }}</h2></div>
        <dl class="facts panel-body">
            <div><dt>{{ __('admin.server.database') }}</dt><dd>{!! $yes($o['db_ok'], __('admin.server.connected'), __('admin.server.not_connected')) !!} <span class="muted" dir="ltr">{{ $o['db_driver'] }}{{ $o['db_size'] ? ' · ' . format_bytes($o['db_size']) : '' }}</span></dd></div>
            <div><dt>{{ __('admin.server.scheduler') }}</dt><dd>{!! $yes($o['scheduler_ok'], __('admin.server.running'), __('admin.server.not_running')) !!}
                <span class="muted">{{ $o['scheduler_at'] ? __('admin.server.last_run', ['when' => $o['scheduler_at']->diffForHumans()]) : __('admin.server.never_ran') }}</span>
                @if ($o['scheduler_php'])<span class="muted" dir="ltr">· PHP {{ $o['scheduler_php'] }}</span>@endif</dd></div>
            <div><dt>{{ __('admin.server.queue') }}</dt><dd><span dir="ltr">{{ $o['queue'] }}</span> · {{ __('admin.server.jobs_waiting', ['count' => $jobs['pending_total']]) }}
                @if ($jobs['failed_total']) · <span class="pill pill-red">{{ __('admin.server.jobs_failed_count', ['count' => $jobs['failed_total']]) }}</span>@endif</dd></div>
            <div><dt>{{ __('admin.server.last_backup') }}</dt><dd>{{ $o['last_backup'] ? $o['last_backup']['created_at']->diffForHumans() : __('admin.server.no_backup') }}</dd></div>
            <div><dt>{{ __('admin.server.environment') }}</dt><dd dir="ltr">{{ $o['env'] }}
                @if ($o['debug'])<span class="pill {{ $o['env'] === 'production' ? 'pill-red' : 'pill-orange' }}">APP_DEBUG on</span>@endif</dd></div>
            <div><dt>{{ __('admin.server.versions') }}</dt><dd dir="ltr">PHP {{ $o['php'] }} · Laravel {{ $o['laravel'] }}</dd></div>
            <div><dt>{{ __('admin.server.caches') }}</dt><dd>
                {!! $yes($o['config_cached'], __('admin.server.config_cached'), __('admin.server.config_not_cached')) !!}
                {!! $yes($o['routes_cached'], __('admin.server.routes_cached'), __('admin.server.routes_not_cached')) !!}</dd></div>
            <div><dt>{{ __('admin.server.drivers') }}</dt><dd dir="ltr">cache {{ $o['cache'] }} · sms {{ $o['sms'] ?? '—' }} · push {{ $o['push'] ?? '—' }}</dd></div>
            <div><dt>{{ __('admin.server.storage_link') }}</dt><dd>{!! $yes($o['storage_linked'], __('admin.server.linked'), __('admin.server.not_linked')) !!}</dd></div>
            <div><dt>{{ __('admin.server.disk_free') }}</dt><dd dir="ltr">{{ $o['disk_free'] !== null ? format_bytes($o['disk_free']) : '—' }}</dd></div>
        </dl>
        @unless ($o['scheduler_ok'])
            <div class="panel-body" style="padding-top:0">
                <div class="alert alert-warning stack" style="margin:0">
                    <div>{{ __('admin.server.cron_hint') }}</div>
                    <div class="setup-code-row">
                        <code dir="ltr" id="cron-line" style="display:block;user-select:all;word-break:break-all">{{ $o['cron_line'] }}</code>
                        <button type="button" class="btn btn-secondary btn-sm" data-copy="#cron-line" data-copied="{{ __('admin.riders.copied') }}">{{ __('admin.riders.copy') }}</button>
                    </div>
                    <ul style="margin:0;padding-inline-start:20px">
                        @foreach (__('admin.server.cron_steps', ['php' => \App\Repositories\Admin\ServerToolsRepository::phpCli()]) as $step)<li>{{ $step }}</li>@endforeach
                    </ul>
                    @if ($o['cron_log'])
                        <div>
                            <strong>{{ __('admin.server.cron_log', ['when' => $o['cron_log']['at']->diffForHumans()]) }}</strong>
                            <pre class="console" dir="ltr" style="margin-top:6px">{{ implode("\n", $o['cron_log']['lines']) ?: '—' }}</pre>
                        </div>
                    @else
                        <div class="muted">{{ __('admin.server.cron_log_none') }}</div>
                    @endif
                </div>
            </div>
        @endunless
    </section>

    {{-- Push notifications --}}
    @php
        $fcm = $push['driver'] === 'fcm';
        $projectOk = $push['credentials_ok'] && $push['project'] === $push['app_project'];
    @endphp
    <section class="panel" id="push">
        <div class="panel-heading">
            <div><h2>{{ __('admin.server.push_title') }}</h2><p>{{ __('admin.server.push_hint') }}</p></div>
            <span class="pill {{ $fcm && $projectOk && $push['devices'] ? 'pill-green' : 'pill-red' }}">
                {{ $fcm && $projectOk && $push['devices'] ? __('admin.server.push_ready') : __('admin.server.push_not_ready') }}
            </span>
        </div>
        <dl class="facts panel-body">
            <div><dt>{{ __('admin.server.push_driver') }}</dt><dd>{!! $yes($fcm, 'fcm', $push['driver'] ?: '—') !!}</dd></div>
            <div><dt>{{ __('admin.server.push_key') }}</dt><dd>
                {!! $yes($push['credentials_ok'], __('admin.server.push_key_ok'), __('admin.server.push_key_missing')) !!}
                @if ($push['project'])
                    <span class="muted" dir="ltr">{{ $push['project'] }}</span>
                @endif</dd></div>
            <div><dt>{{ __('admin.server.push_project') }}</dt><dd>
                {!! $yes($projectOk, __('admin.server.push_project_match'), __('admin.server.push_project_mismatch', ['app' => $push['app_project']])) !!}</dd></div>
            <div><dt>{{ __('admin.server.push_devices') }}</dt><dd>{{ __('admin.server.push_devices_value', ['devices' => $push['devices'], 'riders' => $push['riders_with_device']]) }}</dd></div>
            <div style="grid-column:1/-1"><dt>{{ __('admin.server.push_last_error') }}</dt><dd dir="ltr" class="ltr">
                @if ($push['last_error'])
                    <span class="text-danger">{{ $push['last_error']['error'] }}</span>
                    <span class="muted">· {{ \Illuminate\Support\Carbon::createFromTimestamp($push['last_error']['at'])->diffForHumans() }}</span>
                @else
                    —
                @endif</dd></div>
        </dl>

        @foreach (array_filter([
            !$fcm ? __('admin.server.push_fix_driver') : null,
            $fcm && !$push['credentials_ok'] ? __('admin.server.push_fix_key') : null,
            $push['credentials_ok'] && !$projectOk ? __('admin.server.push_fix_project', ['app' => $push['app_project']]) : null,
            !$push['devices'] ? __('admin.server.push_fix_devices') : null,
        ]) as $fix)
            <div class="panel-body" style="padding-top:0"><div class="alert alert-warning" style="margin:0">{{ $fix }}</div></div>
        @endforeach

        <div class="panel-body stack" style="padding-top:0">
            @if ($push['test_riders']->isNotEmpty())
                <form method="POST" action="{{ route('admin.server-tools.push-test') }}" class="filter-bar">
                    @csrf
                    <select class="form-control" name="rider_id" style="max-width:320px" aria-label="{{ __('admin.riders.name') }}">
                        @foreach ($push['test_riders'] as $r)<option value="{{ $r->id }}">{{ $r->full_name }}</option>@endforeach
                    </select>
                    <button type="submit" class="btn btn-primary">{{ __('admin.server.push_test') }}</button>
                    <small class="muted">{{ __('admin.server.push_test_hint') }}</small>
                </form>
            @endif

            @if ($push['recent']->isNotEmpty())
                <div class="table-responsive">
                    <table class="data-table">
                        <thead><tr><th>{{ __('admin.server.push_recent') }}</th><th>{{ __('admin.common.status') }}</th><th>{{ __('admin.server.push_devices') }}</th><th>{{ __('admin.server.made') }}</th></tr></thead>
                        <tbody>
                            @foreach ($push['recent'] as $n)
                                <tr>
                                    <td>{{ $n->tr('title') }}</td>
                                    <td><span class="pill {{ $n->status === 'sent' ? 'pill-green' : ($n->status === 'failed' ? 'pill-red' : 'pill-orange') }}">{{ $n->status }}</span></td>
                                    <td dir="ltr">{{ __('admin.server.push_counts', ['sent' => $n->push_sent, 'devices' => $n->devices_count, 'failed' => $n->push_failed]) }}</td>
                                    <td class="muted">{{ $n->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    {{-- Commands --}}
    <section class="panel" id="commands">
        <div class="panel-heading"><div><h2>{{ __('admin.server.commands_title') }}</h2><p>{{ __('admin.server.commands_hint') }}</p></div></div>
        <div class="panel-body stack">
            @if (session('command_output'))
                <pre class="console" dir="ltr">{{ session('command_output') }}</pre>
            @endif
            @foreach (collect($commands)->groupBy(fn($c) => $c[2], true) as $group => $items)
                <div>
                    <h3 class="tool-group">{{ __('admin.server.groups.' . $group) }}</h3>
                    <div class="tool-grid">
                        @foreach ($items as $key => [$command, $options, $g, $confirm])
                            <form method="POST" action="{{ route('admin.server-tools.command') }}" class="tool"
                                  @if ($confirm) data-confirm="{{ __('admin.server.confirm_command', ['command' => $command]) }}" @endif>
                                @csrf
                                <input type="hidden" name="command" value="{{ $key }}">
                                <button type="submit" class="btn {{ $confirm ? 'btn-danger' : 'btn-secondary' }}">{{ __('admin.server.commands.' . $key . '.label') }}</button>
                                <small class="muted">{{ __('admin.server.commands.' . $key . '.hint') }}</small>
                                <code dir="ltr" class="muted">php artisan {{ $command }}</code>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Backups --}}
    <section class="panel" id="backups">
        <div class="panel-heading">
            <div><h2>{{ __('admin.server.backups_title') }}</h2><p>{{ __('admin.server.backups_hint', ['keep' => \App\Repositories\Admin\ServerToolsRepository::KEEP_BACKUPS]) }}</p></div>
            <form method="POST" action="{{ route('admin.server-tools.backups.store') }}">
                @csrf
                <button type="submit" class="btn btn-primary">{{ __('admin.server.backup_now') }}</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>{{ __('admin.server.file') }}</th><th>{{ __('admin.server.made') }}</th><th>{{ __('admin.server.size') }}</th><th></th></tr></thead>
                <tbody>
                    @forelse ($backups as $backup)
                        <tr>
                            <td dir="ltr" class="ltr"><code>{{ $backup['name'] }}</code></td>
                            <td class="muted">{{ $backup['created_at']->format('Y-m-d H:i') }} · {{ $backup['created_at']->diffForHumans() }}</td>
                            <td dir="ltr">{{ format_bytes($backup['size']) }}</td>
                            <td style="display:flex;gap:6px;justify-content:flex-end">
                                <a class="btn btn-secondary btn-sm" href="{{ route('admin.server-tools.backups.download', $backup['name']) }}">{{ __('admin.server.download') }}</a>
                                <form method="POST" action="{{ route('admin.server-tools.backups.destroy', $backup['name']) }}" data-confirm="{{ __('admin.common.confirm_delete') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">{{ __('admin.common.delete') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">{{ __('admin.server.no_backups') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="hint" style="padding:0 20px 16px;margin:12px 0 0">{{ __('admin.server.restore_hint') }}</p>
    </section>

    {{-- Jobs --}}
    <section class="panel" id="jobs">
        <div class="panel-heading">
            <div><h2>{{ __('admin.server.jobs_title') }}</h2><p>{{ __('admin.server.jobs_hint') }}</p></div>
            <form method="POST" action="{{ route('admin.server-tools.command') }}">
                @csrf
                <input type="hidden" name="command" value="queue_work">
                <button type="submit" class="btn btn-primary">{{ __('admin.server.commands.queue_work.label') }}</button>
            </form>
        </div>
        <div class="panel-body">
            @forelse ($jobs['pending'] as $queue)
                <p style="margin:0 0 6px">{{ __('admin.server.queue_line', ['queue' => $queue->queue, 'count' => $queue->total]) }}
                    <span class="muted">· {{ __('admin.server.oldest', ['when' => \Illuminate\Support\Carbon::createFromTimestamp($queue->oldest)->diffForHumans()]) }}</span></p>
            @empty
                <p class="muted" style="margin:0">{{ __('admin.server.queue_empty') }}</p>
            @endforelse
        </div>

        <div class="panel-heading" style="border-top:1px solid #EEF2F6">
            <h2>{{ __('admin.server.failed_title') }} <span class="pill {{ $jobs['failed_total'] ? 'pill-red' : 'pill-green' }}">{{ $jobs['failed_total'] }}</span></h2>
            @if ($jobs['failed_total'])
                <div style="display:flex;gap:6px">
                    <form method="POST" action="{{ route('admin.server-tools.jobs.retry', 'all') }}">@csrf<button type="submit" class="btn btn-secondary btn-sm">{{ __('admin.server.retry_all') }}</button></form>
                    <form method="POST" action="{{ route('admin.server-tools.jobs.forget', 'all') }}" data-confirm="{{ __('admin.server.confirm_flush') }}">@csrf @method('DELETE')<button type="submit" class="btn btn-danger btn-sm">{{ __('admin.server.delete_all') }}</button></form>
                </div>
            @endif
        </div>
        @if ($jobs['failed']->isNotEmpty())
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>{{ __('admin.server.job') }}</th><th>{{ __('admin.server.error') }}</th><th>{{ __('admin.server.failed_at') }}</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($jobs['failed'] as $job)
                            <tr>
                                <td dir="ltr"><strong>{{ $job['name'] }}</strong><br><small class="muted">{{ $job['queue'] }}</small></td>
                                <td dir="ltr" class="muted" style="max-width:520px;word-break:break-word">{{ $job['error'] }}</td>
                                <td class="muted">{{ $job['failed_at'] }}</td>
                                <td style="display:flex;gap:6px;justify-content:flex-end">
                                    <form method="POST" action="{{ route('admin.server-tools.jobs.retry', $job['uuid']) }}">@csrf<button type="submit" class="btn btn-secondary btn-sm">{{ __('admin.server.retry') }}</button></form>
                                    <form method="POST" action="{{ route('admin.server-tools.jobs.forget', $job['uuid']) }}">@csrf @method('DELETE')<button type="submit" class="btn btn-danger btn-sm">{{ __('admin.common.delete') }}</button></form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty">{{ __('admin.server.no_failed') }}</p>
        @endif
    </section>
@endsection
