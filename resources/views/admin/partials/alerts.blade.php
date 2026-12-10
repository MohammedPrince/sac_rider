@if (session('success'))
    <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
@endif
@if ($errors->any() && !$errors->has('login'))
    <div class="alert alert-danger" role="alert">
        {{ __('admin.common.fix_errors') }}
        @if ($errors->has('steps'))
            <br>{{ $errors->first('steps') }}
        @endif
    </div>
@endif
@if (auth('admin')->check() && !auth('admin')->user()->canEdit())
    <div class="alert alert-info">{{ __('admin.common.read_only') }}</div>
@endif
