@if (session('success'))
    <div class="alert alert-success d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger d-flex align-items-center gap-2 border-0 shadow-sm" role="alert">
        <i class="bi bi-exclamation-triangle-fill"></i> {{ session('error') }}
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger border-0 shadow-sm" role="alert">
        @foreach ($errors->all() as $error)
            <div><i class="bi bi-exclamation-circle"></i> {{ $error }}</div>
        @endforeach
    </div>
@endif
