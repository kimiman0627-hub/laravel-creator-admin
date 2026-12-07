@extends('layouts.app')

@section('title', '정산 관리')
@section('crumb', '크리에이터 월별 정산 · 정산금 = (결제 − 환불) − 수수료')

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $pendingCount = $settlements->where('status', \App\Enums\SettlementStatus::Pending)->count();
    @endphp

    <div class="filter-bar d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
        <form method="GET" class="d-flex gap-2 align-items-center flex-grow-1 flex-sm-grow-0">
            <label class="muted small text-nowrap" for="period">정산월</label>
            <select name="period" id="period" class="form-select" data-autosubmit style="min-width:150px">
                @foreach ($periods as $p)
                    <option value="{{ $p }}" @selected($p === $period)>{{ \Illuminate\Support\Carbon::parse($p.'-01')->format('Y년 n월') }}</option>
                @endforeach
            </select>
        </form>
        @if ($isAdmin)
            <div class="d-flex flex-wrap gap-2">
                <form method="POST" action="{{ route('settlements.generate') }}" data-confirm="{{ $period }} 정산을 생성(재계산)할까요? 승인된 건은 바뀌지 않습니다.">
                    @csrf <input type="hidden" name="period" value="{{ $period }}">
                    <button class="btn btn-outline-primary"><i class="bi bi-calculator"></i> 정산 생성/재계산</button>
                </form>
                @if ($pendingCount)
                    <form method="POST" action="{{ route('settlements.approve-all') }}" data-confirm="정산대기 {{ $pendingCount }}건을 모두 승인할까요?">
                        @csrf <input type="hidden" name="period" value="{{ $period }}">
                        <button class="btn btn-primary"><i class="bi bi-check2-all"></i> 일괄 승인 ({{ $pendingCount }})</button>
                    </form>
                @endif
            </div>
        @else
            <span class="small muted"><i class="bi bi-lock"></i> 정산 승인·지급은 최고관리자만 할 수 있습니다.</span>
        @endif
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-6 col-lg-3"><div class="card kpi"><div class="label">총 결제</div><div class="value">{{ number_format($settlements->sum('gross_amount')) }}원</div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card kpi"><div class="label">환불</div><div class="value text-warning">{{ number_format($settlements->sum('refund_amount')) }}원</div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card kpi"><div class="label">플랫폼 수수료</div><div class="value">{{ number_format($settlements->sum('fee_amount')) }}원</div></div></div>
        <div class="col-sm-6 col-lg-3"><div class="card kpi"><div class="label">지급할 정산금</div><div class="value text-primary">{{ number_format($settlements->sum('net_amount')) }}원</div></div></div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr><th>크리에이터</th><th class="num">결제</th><th class="num">환불</th><th class="num">수수료율</th><th class="num">수수료</th><th class="num">정산금</th><th>상태</th><th>승인</th>@if($isAdmin)<th class="text-end">처리</th>@endif</tr>
                </thead>
                <tbody>
                @forelse ($settlements as $s)
                    <tr>
                        <td><span class="fw-semibold">{{ $s->creator->channel_name }}</span><br><span class="muted small">{{ $s->creator->name }} · {{ $s->creator->bank_name }}</span></td>
                        <td class="num">{{ number_format($s->gross_amount) }}</td>
                        <td class="num text-warning">{{ $s->refund_amount ? '-'.number_format($s->refund_amount) : '0' }}</td>
                        <td class="num muted">{{ rtrim(rtrim($s->fee_rate, '0'), '.') }}%</td>
                        <td class="num">-{{ number_format($s->fee_amount) }}</td>
                        <td class="num fw-bold">{{ number_format($s->net_amount) }}원</td>
                        <td><span class="badge text-bg-{{ $s->status->color() }}">{{ $s->status->label() }}</span></td>
                        <td class="small muted">
                            @if ($s->approved_at)
                                {{ $s->approver?->name }}<br>{{ $s->approved_at->format('m.d H:i') }}
                            @else - @endif
                        </td>
                        @if ($isAdmin)
                            <td class="text-end">
                                @if ($s->status === \App\Enums\SettlementStatus::Pending)
                                    <form method="POST" action="{{ route('settlements.approve', $s) }}" class="d-inline">@csrf
                                        <button class="btn btn-sm btn-primary">승인</button></form>
                                @elseif ($s->status === \App\Enums\SettlementStatus::Approved)
                                    <form method="POST" action="{{ route('settlements.pay', $s) }}" class="d-inline" data-confirm="{{ number_format($s->net_amount) }}원 지급 완료로 처리할까요?">@csrf
                                        <button class="btn btn-sm btn-success">지급 완료</button></form>
                                @else
                                    <span class="small muted">{{ $s->paid_at?->format('m.d') }} 지급</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center muted py-5">
                        {{ $period }} 정산 데이터가 없습니다.
                        @if ($isAdmin) <br>상단의 <b>정산 생성</b> 버튼을 눌러 주세요. @endif
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
