@php
    $class = ['pending' => 'pill-orange', 'approved' => 'pill-green', 'rejected' => 'pill-red', 'suspended' => 'pill-gray'][$status] ?? 'pill-gray';
@endphp
<span class="pill {{ $class }}">{{ __('admin.statuses.' . $status) }}</span>
