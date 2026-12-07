@extends('layouts.app')

@section('title', '크리에이터')
@section('crumb', '크리에이터 · '.$creators->count().'명')

@section('content')
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr><th>채널</th><th>카테고리</th><th class="num">수수료율</th><th class="num">활성 구독자</th><th class="num">이번 달 매출</th><th class="num">누적 매출</th><th>정산 계좌</th><th></th></tr>
                </thead>
                <tbody>
                @foreach ($creators as $c)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar">{{ mb_substr($c->channel_name, 0, 1) }}</span>
                                <span><span class="fw-semibold">{{ $c->channel_name }}</span><br><span class="muted small">{{ $c->name }} · {{ $c->email }}</span></span>
                            </div>
                        </td>
                        <td><span class="badge text-bg-light">{{ $c->category }}</span></td>
                        <td class="num">{{ rtrim(rtrim($c->fee_rate, '0'), '.') }}%</td>
                        <td class="num">{{ number_format($c->active_subscribers) }}</td>
                        <td class="num fw-semibold">{{ number_format($c->month_revenue ?? 0) }}원</td>
                        <td class="num">{{ number_format($c->total_revenue ?? 0) }}원</td>
                        <td class="muted">{{ $c->bank_name }}</td>
                        <td><a href="{{ route('payments.index', ['creator_id' => $c->id]) }}" class="btn btn-sm btn-light">결제 내역</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
