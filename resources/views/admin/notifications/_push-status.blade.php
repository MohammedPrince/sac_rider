{{-- Push delivery for a notification $n. --}}
@php
    $class = ['queued' => 'pill-gray', 'sending' => 'pill-blue', 'sent' => 'pill-green', 'failed' => 'pill-red'][$n->status] ?? 'pill-gray';
@endphp
<span class="pill {{ $class }}">{{ __('admin.notifications.statuses.' . $n->status) }}</span>
@if ($n->status === 'sent')
    <br><small class="muted">{{ __('admin.notifications.push_counts', ['sent' => $n->push_sent, 'devices' => $n->devices_count]) }}</small>
@endif
