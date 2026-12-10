{{-- @include('admin.partials.delete-button', ['action' => route(...), 'label' => ...]) --}}
<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm ?? __('admin.common.confirm_delete') }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="icon-btn danger" title="{{ $label ?? __('admin.common.delete') }}" aria-label="{{ $label ?? __('admin.common.delete') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/></svg>
    </button>
</form>
