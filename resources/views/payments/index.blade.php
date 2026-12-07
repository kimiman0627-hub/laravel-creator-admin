@extends('layouts.app')

@section('title', '결제 내역')
@section('crumb', '결제 · 검색 결과 '.number_format($summary->cnt).'건')

@section('content')
    <form class="filter-bar row g-2 align-items-end mb-3" method="GET">
        <div class="col-lg">
            <label class="form-label small muted mb-1">검색</label>
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="주문번호, 회원명">
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label small muted mb-1">크리에이터</label>
            <select name="creator_id" class="form-select">
                <option value="">전체</option>
                @foreach ($creators as $id => $name)
                    <option value="{{ $id }}" @selected(($filters['creator_id'] ?? '') == $id)>{{ $name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-auto">
            <label class="form-label small muted mb-1">상태</label>
            <select name="status" class="form-select" style="min-width:120px">
                <option value="">전체</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-auto">
            <label class="form-label small muted mb-1">결제수단</label>
            <select name="method" class="form-select" style="min-width:120px">
                <option value="">전체</option>
                @foreach ($methods as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['method'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-auto">
            <label class="form-label small muted mb-1">결제일</label>
            <div class="input-group">
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                <span class="input-group-text bg-white">~</span>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
            </div>
        </div>
        <div class="col-lg-auto d-flex gap-2">
            <button class="btn btn-primary text-nowrap"><i class="bi bi-search"></i> 검색</button>
            <a href="{{ route('payments.index') }}" class="btn btn-light text-nowrap">초기화</a>
        </div>
    </form>

    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="card kpi"><div class="label">검색 건수</div><div class="value">{{ number_format($summary->cnt) }}건</div></div></div>
        <div class="col-md-4"><div class="card kpi"><div class="label">결제 금액</div><div class="value text-primary">{{ number_format($summary->paid) }}원</div></div></div>
        <div class="col-md-4"><div class="card kpi"><div class="label">환불 금액</div><div class="value text-warning">{{ number_format($summary->refunded) }}원</div></div></div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>결제 목록</span>
            <a href="{{ route('payments.export', $filters) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> 엑셀 다운로드</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr><th>주문번호</th><th>결제일시</th><th>회원</th><th>크리에이터</th><th>결제수단</th><th class="num">금액</th><th>상태</th></tr>
                </thead>
                <tbody>
                @forelse ($payments as $p)
                    <tr>
                        <td><a href="{{ route('payments.show', $p) }}" class="text-decoration-none font-monospace small">{{ $p->order_no }}</a></td>
                        <td class="muted small">{{ $p->paid_at->format('Y.m.d H:i') }}</td>
                        <td class="fw-semibold">{{ $p->member->name }}</td>
                        <td>{{ $p->creator->channel_name }}</td>
                        <td><span class="badge rounded-pill bg-{{ $p->method->color() }}-subtle text-{{ $p->method->color() }}-emphasis">{{ $p->method->label() }}</span></td>
                        <td class="num">{{ number_format($p->amount) }}원</td>
                        <td><span class="badge text-bg-{{ $p->status->color() }}">{{ $p->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center muted py-5">검색 결과가 없습니다.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <div class="card-footer bg-white d-flex justify-content-center py-3">{{ $payments->links() }}</div>
        @endif
    </div>
@endsection
