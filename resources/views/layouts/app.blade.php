<!doctype html>
<html lang="ko">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f172a">
    <title>@yield('title', '대시보드') · {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/static/pretendard.min.css" rel="stylesheet" integrity="sha384-ei/b2Mz3F5J8nqTvpKS89CkzDCuD7Cc+/F+OsaPUKItzHgLNKnGq3rjtYq/B7RnO" crossorigin="anonymous">
    @include('partials.styles')
    @stack('head')
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="메인 메뉴">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-mark"><i class="bi bi-play-btn-fill"></i></span>
            <span>Creator<b>Admin</b></span>
        </a>

        @php
            $menu = [
                ['route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'grid-1x2', 'label' => '대시보드'],
                ['route' => 'members.index', 'match' => 'members.*', 'icon' => 'people', 'label' => '회원 관리'],
                ['route' => 'creators.index', 'match' => 'creators.*', 'icon' => 'person-video3', 'label' => '크리에이터'],
                ['route' => 'payments.index', 'match' => 'payments.*', 'icon' => 'credit-card', 'label' => '결제 내역'],
                ['route' => 'settlements.index', 'match' => 'settlements.*', 'icon' => 'cash-coin', 'label' => '정산 관리'],
            ];
            if (auth()->user()->isAdmin()) {
                $menu[] = ['route' => 'logs.index', 'match' => 'logs.*', 'icon' => 'shield-check', 'label' => '작업 로그'];
            }
        @endphp

        <nav class="nav flex-column gap-1">
            <div class="nav-section">메뉴</div>
            @foreach ($menu as $item)
                <a href="{{ route($item['route']) }}" @class(['nav-link', 'active' => request()->routeIs($item['match'])])>
                    <i class="bi bi-{{ $item['icon'] }}"></i> {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="sidebar-foot">
            <div class="small text-white-50">Portfolio Demo</div>
        </div>
    </aside>
    {{-- 모바일: 메뉴가 열렸을 때 바깥을 누르면 닫히는 배경 --}}
    <div class="nav-backdrop" data-nav-close></div>

    <div class="main">
        <header class="topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-light nav-toggle d-lg-none" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="메뉴 열기">
                    <i class="bi bi-list"></i>
                </button>
                <div class="min-w-0">
                    <div class="crumb text-truncate">@yield('crumb', 'Creator Admin')</div>
                    <h1 class="page-title text-truncate">@yield('title', '대시보드')</h1>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 gap-sm-3 flex-shrink-0">
                <div class="text-end lh-sm">
                    <div class="fw-semibold d-none d-sm-block">{{ auth()->user()->name }}</div>
                    <span class="badge rounded-pill text-bg-{{ auth()->user()->role->color() }}">{{ auth()->user()->role->label() }}</span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-light btn-sm" title="로그아웃"><i class="bi bi-box-arrow-right"></i></button>
                </form>
            </div>
        </header>

        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script nonce="{{ $cspNonce ?? '' }}">
    // data-confirm 속성이 있는 폼은 제출 전에 확인
    document.addEventListener('submit', (e) => {
        const msg = e.target.dataset.confirm;
        if (msg && !confirm(msg)) e.preventDefault();
    });
    // CSP 정책상 인라인 onchange 대신 data 속성으로 동작 연결
    // 모바일 메뉴 열기/닫기
    const navToggle = document.querySelector('[data-nav-toggle]');
    const setNav = (open) => {
        document.body.classList.toggle('nav-open', open);
        navToggle?.setAttribute('aria-expanded', String(open));
    };
    navToggle?.addEventListener('click', () => setNav(!document.body.classList.contains('nav-open')));
    document.querySelector('[data-nav-close]')?.addEventListener('click', () => setNav(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setNav(false); });

    document.addEventListener('change', (e) => {
        const el = e.target;
        if (el.matches('[data-autosubmit]')) el.form.submit();
        if (el.matches('[data-fill]') && el.value) el.form.elements[el.dataset.fill].value = el.value;
    });
</script>
@stack('scripts')
</body>
</html>
