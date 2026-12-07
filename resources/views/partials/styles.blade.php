<style nonce="{{ $cspNonce ?? '' }}">
    :root {
        --bg: #f4f6fb;
        --ink: #0f172a;
        --muted: #64748b;
        --line: #e7ebf3;
        --side: #0f172a;
        --accent: #4f46e5;
        --bs-body-font-family: "Pretendard", -apple-system, BlinkMacSystemFont, system-ui, sans-serif;
        --bs-primary: #4f46e5;
        --bs-primary-rgb: 79, 70, 229;
        --bs-link-color: #4f46e5;
        --bs-link-color-rgb: 79, 70, 229;
    }
    body { background: var(--bg); color: var(--ink); font-size: .925rem; }
    .btn-primary { --bs-btn-bg: #4f46e5; --bs-btn-border-color: #4f46e5; --bs-btn-hover-bg: #4338ca; --bs-btn-hover-border-color: #4338ca; --bs-btn-active-bg: #3730a3; }
    .btn-outline-primary { --bs-btn-color: #4f46e5; --bs-btn-border-color: #c7c4f7; --bs-btn-hover-bg: #4f46e5; --bs-btn-hover-border-color: #4f46e5; }
    .text-bg-primary { background-color: #4f46e5 !important; }

    .app { display: flex; min-height: 100vh; }
    .sidebar { width: 236px; flex-shrink: 0; background: var(--side); color: #cbd5e1; padding: 22px 14px; position: sticky; top: 0; height: 100vh; display: flex; flex-direction: column; overflow-y: auto; }
    .brand { display: flex; align-items: center; gap: 10px; color: #fff; text-decoration: none; font-size: 1.1rem; padding: 0 8px 22px; letter-spacing: -.01em; }
    .brand b { color: #a5b4fc; font-weight: 700; }
    .brand-mark { width: 32px; height: 32px; border-radius: 9px; background: linear-gradient(135deg, #6366f1, #8b5cf6); display: grid; place-items: center; color: #fff; }
    .nav-section { font-size: .72rem; text-transform: uppercase; letter-spacing: .08em; color: #64748b; padding: 6px 12px; }
    .sidebar .nav-link { color: #cbd5e1; border-radius: 8px; padding: 9px 12px; display: flex; align-items: center; gap: 10px; }
    .sidebar .nav-link:hover { background: rgba(255,255,255,.06); color: #fff; }
    .sidebar .nav-link.active { background: #4f46e5; color: #fff; box-shadow: 0 6px 16px rgba(79,70,229,.35); }
    .sidebar-foot { margin-top: auto; padding: 0 12px; }

    .main { flex: 1; min-width: 0; }
    .topbar { display: flex; justify-content: space-between; align-items: center; padding: 18px 28px; background: #fff; border-bottom: 1px solid var(--line); }
    .crumb { font-size: .78rem; color: var(--muted); }
    .page-title { font-size: 1.3rem; font-weight: 700; margin: 0; letter-spacing: -.02em; }
    .content { padding: 24px 28px 40px; }

    .card { border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
    .card-header { background: #fff; border-bottom: 1px solid var(--line); padding: 14px 18px; font-weight: 600; border-radius: 14px 14px 0 0 !important; }
    .kpi { padding: 18px 20px; }
    .kpi .label { color: var(--muted); font-size: .82rem; }
    .kpi .value { font-size: 1.55rem; font-weight: 700; letter-spacing: -.02em; margin-top: 4px; }
    .kpi .icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; font-size: 1.2rem; }
    .delta-up { color: #059669; } .delta-down { color: #dc2626; }

    .table { --bs-table-bg: transparent; margin: 0; }
    .table > thead th { font-size: .78rem; color: var(--muted); font-weight: 600; background: #f8fafc; border-bottom: 1px solid var(--line); white-space: nowrap; }
    .table > :not(caption) > * > * { padding: .7rem .9rem; border-color: #eef1f6; }
    .table-hover > tbody > tr:hover > * { --bs-table-bg-state: #f8f9ff; }
    .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .badge { font-weight: 600; }
    .filter-bar { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 14px 16px; }
    .form-control, .form-select { border-color: #dfe4ee; }
    .pagination { margin: 0; }
    .avatar { width: 34px; height: 34px; border-radius: 50%; background: #eef2ff; color: #4f46e5; display: inline-grid; place-items: center; font-weight: 700; font-size: .85rem; }
    .muted { color: var(--muted); }
    .min-w-0 { min-width: 0; }
    .nav-toggle { font-size: 1.25rem; line-height: 1; padding: 6px 10px; }
    .nav-backdrop { display: none; }
    .chart-box { position: relative; height: 300px; }
    .chart-box-sm { position: relative; height: 260px; }

    /* ---------- 태블릿·모바일 (992px 미만): 사이드바를 서랍 메뉴로 ---------- */
    @media (max-width: 991.98px) {
        .sidebar { position: fixed; left: 0; top: 0; z-index: 1045; width: 260px; transform: translateX(-100%); transition: transform .22s ease; box-shadow: none; }
        body.nav-open { overflow: hidden; }
        body.nav-open .sidebar { transform: none; box-shadow: 8px 0 30px rgba(15,23,42,.35); }
        body.nav-open .nav-backdrop { display: block; position: fixed; inset: 0; z-index: 1040; background: rgba(15,23,42,.45); }
        .topbar { position: sticky; top: 0; z-index: 1030; padding: 12px 16px; }
        .content { padding: 16px 16px 32px; }
    }

    /* ---------- 모바일 (768px 미만) ---------- */
    @media (max-width: 767.98px) {
        .page-title { font-size: 1.12rem; }
        .crumb { font-size: .72rem; }
        .kpi { padding: 14px 16px; }
        .kpi .value { font-size: 1.3rem; }
        .kpi .icon { width: 36px; height: 36px; font-size: 1rem; }
        .card-header { padding: 12px 14px; }
        .filter-bar { padding: 12px; }
        /* 표는 줄바꿈 대신 가로 스크롤 */
        .table > :not(caption) > * > * { white-space: nowrap; padding: .6rem .7rem; }
        .chart-box { height: 230px; }
        .chart-box-sm { height: 240px; }
    }
    @media (prefers-reduced-motion: reduce) { .sidebar { transition: none; } }
</style>
