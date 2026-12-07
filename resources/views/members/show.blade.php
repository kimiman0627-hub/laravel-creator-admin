@extends('layouts.app')

@section('title', $member->name.' 회원')
@section('crumb')
    <a href="{{ route('members.index') }}" class="text-decoration-none muted">회원 관리</a> / 상세
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-body text-center py-4">
                    <span class="avatar mb-2" style="width:64px;height:64px;font-size:1.5rem">{{ mb_substr($member->name, 0, 1) }}</span>
                    <h2 class="h5 fw-bold mb-1">{{ $member->name }}</h2>
                    <div class="muted">{{ $member->email }}</div>
                    <span class="badge text-bg-{{ $member->status->color() }} mt-2">{{ $member->status->label() }}</span>
                </div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between"><span class="muted">연락처</span><span>{{ $member->masked_phone }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="muted">가입일</span><span>{{ $member->created_at->format('Y.m.d') }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="muted">최근 접속</span><span>{{ $member->last_login_at?->format('Y.m.d H:i') ?? '-' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="muted">누적 결제</span><span class="fw-bold">{{ number_format($paidTotal) }}원</span></li>
                </ul>
            </div>
        </div>

        <div class="col-xl-8">
            <div class="card mb-3">
                <div class="card-header">구독 ({{ $member->subscriptions->count() }})</div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>크리에이터</th><th>플랜</th><th class="num">월 금액</th><th>상태</th><th>시작일</th><th>다음 결제 / 해지일</th></tr></thead>
                        <tbody>
                        @forelse ($member->subscriptions as $s)
                            <tr>
                                <td class="fw-semibold">{{ $s->creator->channel_name }}</td>
                                <td>{{ $s->plan_label }}</td>
                                <td class="num">{{ number_format($s->price) }}원</td>
                                <td><span class="badge text-bg-{{ $s->status->color() }}">{{ $s->status->label() }}</span></td>
                                <td class="muted small">{{ $s->started_at->format('Y.m.d') }}</td>
                                <td class="muted small">{{ ($s->next_billing_at ?? $s->canceled_at)?->format('Y.m.d') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center muted py-4">구독 내역이 없습니다.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header">결제 내역</div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>주문번호</th><th>결제일시</th><th>크리에이터</th><th class="num">금액</th><th>상태</th></tr></thead>
                        <tbody>
                        @forelse ($payments as $p)
                            <tr>
                                <td><a href="{{ route('payments.show', $p) }}" class="text-decoration-none font-monospace small">{{ $p->order_no }}</a></td>
                                <td class="muted small">{{ $p->paid_at->format('Y.m.d H:i') }}</td>
                                <td>{{ $p->creator->channel_name }}</td>
                                <td class="num">{{ number_format($p->amount) }}원</td>
                                <td><span class="badge text-bg-{{ $p->status->color() }}">{{ $p->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center muted py-4">결제 내역이 없습니다.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($payments->hasPages())
                    <div class="card-footer bg-white d-flex justify-content-center py-3">{{ $payments->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
