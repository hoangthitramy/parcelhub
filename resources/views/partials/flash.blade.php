@if (session('success'))
    <div class="alert alert-success" role="status"><x-icon name="check" />{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-error" role="alert"><x-icon name="alert" />{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-error" role="alert"><x-icon name="alert" />{{ $errors->first() }}</div>
@endif
