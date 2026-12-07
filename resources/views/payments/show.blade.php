@extends('layouts.app')

@section('title', '결제 상세')
@section('crumb')
    <a href="{{ route('payments.index') }}" class="text-decoration-none muted">결제 내역</a> / {{ $payment->order_no }}
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="font-monospace">{{ $payment->order_no }}</span>
                    <span class="badge text-bg-{{ $payment->status->color() }} fs-6">{{ $payment->status->label() }}</span>
                </div>
                <div class="card-body">
                    <div class="text-center py-3 border-bottom mb-3">
                        <div class="muted small">결제 금액</div>
                        <div class="display-6 fw-bold">{{ number_format($payment->amount) }}<span class="fs-4">원</span></div>
                    </div>
                    <dl class="row mb-0">
                        <dt class="col-4 muted fw-normal">회원</dt>
                        <dd class="col-8"><a href="{{ route('members.show', $payment->member) }}" class="text-decoration-none fw-semibold">{{ $payment->member->name }}</a> <span class="muted small">{{ $payment->member->email }}</span></dd>
                        <dt class="col-4 muted fw-normal">크리에이터</dt>
                        <dd class="col-8">{{ $payment->creator->channel_name }}</dd>
                        <dt class="col-4 muted fw-normal">구독 플랜</dt>
                        <dd class="col-8">{{ $payment->subscription?->plan_label ?? '-' }}</dd>
                        <dt class="col-4 muted fw-normal">결제수단</dt>
                        <dd class="col-8">{{ $payment->method->label() }}</dd>
                        <dt class="col-4 muted fw-normal">결제일시</dt>
                        <dd class="col-8">{{ $payment->paid_at->format('Y-m-d H:i:s') }}</dd>
                        @if ($payment->refunded_at)
                            <dt class="col-4 muted fw-normal">환불일시</dt>
                            <dd class="col-8">{{ $payment->refunded_at->format('Y-m-d H:i:s') }}</dd>
                            <dt class="col-4 muted fw-normal">환불사유</dt>
                            <dd class="col-8">{{ $payment->refund_reason }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-xl-5">
            <div class="card">
                <div class="card-header">환불 처리</div>
                <div class="card-body">
                    @if ($payment->status === \App\Enums\PaymentStatus::Paid)
                        <form method="POST" action="{{ route('payments.refund', $payment) }}" data-confirm="{{ number_format($payment->amount) }}원을 환불할까요? 되돌릴 수 없습니다.">
                            @csrf
                            <label class="form-label fw-semibold">환불 사유</label>
                            <select class="form-select mb-2" data-fill="reason">
                                <option value="">자주 쓰는 사유 선택</option>
                                <option>고객 단순 변심</option>
                                <option>중복 결제</option>
                                <option>콘텐츠 미제공</option>
                                <option>결제 오류</option>
                            </select>
                            <textarea name="reason" rows="3" class="form-control mb-3" placeholder="환불 사유를 입력하세요" required>{{ old('reason') }}</textarea>
                            <button class="btn btn-danger w-100"><i class="bi bi-arrow-counterclockwise"></i> 환불하기</button>
                        </form>
                        <div class="small muted mt-3"><i class="bi bi-info-circle"></i> 해당 월 정산이 승인된 뒤에는 환불할 수 없습니다. 처리 내역은 작업 로그에 기록됩니다.</div>
                    @else
                        <div class="text-center muted py-4"><i class="bi bi-slash-circle fs-3 d-block mb-2"></i>{{ $payment->status->label() }} 상태의 결제는 환불할 수 없습니다.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
