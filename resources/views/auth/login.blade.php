<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>로그인 · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.min.css" rel="stylesheet" integrity="sha384-ei/b2Mz3F5J8nqTvpKS89CkzDCuD7Cc+/F+OsaPUKItzHgLNKnGq3rjtYq/B7RnO" crossorigin="anonymous">
    @include('partials.styles')
    <style nonce="{{ $cspNonce ?? '' }}">
        body { min-height: 100vh; display: grid; place-items: center; background: radial-gradient(1200px 600px at 10% 0%, #e0e7ff 0%, transparent 60%), radial-gradient(900px 500px at 100% 100%, #ede9fe 0%, transparent 55%), #f4f6fb; }
        .login-card { width: 100%; max-width: 410px; }
    </style>
</head>
<body>
<div class="login-card p-3">
    <div class="text-center mb-4">
        <span class="brand-mark mx-auto mb-3" style="width:48px;height:48px;font-size:1.4rem;border-radius:14px"><i class="bi bi-play-btn-fill"></i></span>
        <h1 class="h4 fw-bold mb-1">Creator Admin</h1>
        <div class="muted">크리에이터 구독 플랫폼 관리자</div>
    </div>

    <div class="card p-4">
        @include('partials.flash')
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold">이메일</label>
                <input type="email" name="email" value="{{ old('email', 'admin@demo.test') }}" class="form-control form-control-lg" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">비밀번호</label>
                <input type="password" name="password" class="form-control form-control-lg" required>
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">로그인 상태 유지</label>
            </div>
            <button class="btn btn-primary btn-lg w-100">로그인</button>
        </form>
    </div>

    @if (config('app.demo'))
        <div class="d-flex flex-wrap gap-2 mt-3">
            <a href="{{ route('demo.login', 'admin') }}" class="btn btn-outline-primary flex-fill"><i class="bi bi-lightning-charge"></i> 최고관리자로 체험</a>
            <a href="{{ route('demo.login', 'manager') }}" class="btn btn-outline-secondary flex-fill">운영자로 체험</a>
        </div>
    @endif

    <div class="card mt-3 p-3 small">
        <div class="fw-semibold mb-1"><i class="bi bi-info-circle"></i> 데모 계정 (비밀번호: password)</div>
        <div class="muted">최고관리자 · admin@demo.test — 정산 승인·지급, 작업 로그</div>
        <div class="muted">운영자 · manager@demo.test — 조회·환불만 가능</div>
    </div>
</div>
</body>
</html>
