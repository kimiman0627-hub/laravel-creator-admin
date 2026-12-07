@extends('layouts.app')

@section('title', '대시보드')
@section('crumb', now()->format('Y년 n월 j일').' 기준 · 집계 '.$stats['generated_at'].' (10분 캐시)')

@section('content')
    @php
        $kpis = [
            ['label' => '이번 달 매출', 'value' => number_format($stats['revenue']).'원', 'icon' => 'graph-up-arrow', 'tone' => '#eef2ff;color:#4f46e5',
             'sub' => $stats['revenue_growth'] === null ? '전월 데이터 없음' : null, 'delta' => $stats['revenue_growth']],
            ['label' => '오늘 결제', 'value' => number_format($stats['today_amount']).'원', 'icon' => 'credit-card-2-front', 'tone' => '#ecfdf5;color:#059669',
             'sub' => number_format($stats['today_count']).'건 결제 완료'],
            ['label' => '활성 구독', 'value' => number_format($stats['active_subscriptions']).'명', 'icon' => 'people', 'tone' => '#fff7ed;color:#ea580c',
             'sub' => '이번 달 신규 '.number_format($stats['new_subscriptions']).'건'],
            ['label' => '정산 예정 금액', 'value' => number_format($stats['unsettled_amount']).'원', 'icon' => 'cash-stack', 'tone' => '#fdf2f8;color:#db2777',
             'sub' => '대기·승인 '.$stats['unsettled_count'].'건'],
        ];
    @endphp

    <div class="row g-3 mb-3">
        @foreach ($kpis as $kpi)
            <div class="col-sm-6 col-xl-3">
                <div class="card kpi h-100">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="label">{{ $kpi['label'] }}</div>
                            <div class="value">{{ $kpi['value'] }}</div>
                        </div>
                        <div class="icon" style="background:{{ $kpi['tone'] }}"><i class="bi bi-{{ $kpi['icon'] }}"></i></div>
                    </div>
                    <div class="small mt-2">
                        @isset($kpi['delta'])
                            <span class="{{ $kpi['delta'] >= 0 ? 'delta-up' : 'delta-down' }} fw-semibold">
                                <i class="bi bi-arrow-{{ $kpi['delta'] >= 0 ? 'up' : 'down' }}-right"></i> {{ abs($kpi['delta']) }}%
                            </span>
                            <span class="muted">전월 같은 기간 대비</span>
                        @else
                            <span class="muted">{{ $kpi['sub'] }}</span>
                        @endisset
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <span>월별 매출 추이</span><span class="muted small fw-normal">최근 12개월</span>
                </div>
                <div class="card-body"><div class="chart-box"><canvas id="monthlyChart" aria-label="월별 매출 추이 차트" role="img"></canvas></div></div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <span>결제수단 비중</span><span class="muted small fw-normal">이번 달</span>
                </div>
                <div class="card-body"><div class="chart-box-sm"><canvas id="methodChart" aria-label="결제수단 비중 차트" role="img"></canvas></div></div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <span>이번 달 매출 TOP 5 크리에이터</span>
                    <a href="{{ route('creators.index') }}" class="small fw-normal text-decoration-none">전체 보기</a>
                </div>
                <div class="card-body p-0">
                    @php $topMax = max(1, $stats['top_creators'][0]['revenue'] ?? 1); @endphp
                    @foreach ($stats['top_creators'] as $i => $c)
                        <div class="px-3 py-2 {{ ! $loop->last ? 'border-bottom' : '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <div><span class="badge text-bg-light me-1">{{ $i + 1 }}</span> <span class="fw-semibold">{{ $c['channel_name'] }}</span>
                                    <span class="muted small ms-1">{{ $c['category'] }} · 구독 {{ number_format($c['subscribers']) }}</span></div>
                                <div class="num fw-semibold">{{ number_format($c['revenue']) }}원</div>
                            </div>
                            <div class="progress" style="height:5px"><div class="progress-bar" style="width:{{ round($c['revenue'] / $topMax * 100) }}%;background:#6366f1"></div></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <span>최근 결제</span>
                    <a href="{{ route('payments.index') }}" class="small fw-normal text-decoration-none">전체 보기</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead><tr><th>결제일시</th><th>회원</th><th>크리에이터</th><th class="num">금액</th><th>상태</th></tr></thead>
                        <tbody>
                        @foreach ($recentPayments as $p)
                            <tr>
                                <td class="muted small">{{ $p->paid_at->format('m.d H:i') }}</td>
                                <td><a href="{{ route('payments.show', $p) }}" class="text-decoration-none text-reset fw-semibold">{{ $p->member->name }}</a></td>
                                <td>{{ $p->creator->channel_name }}</td>
                                <td class="num">{{ number_format($p->amount) }}원</td>
                                <td><span class="badge text-bg-{{ $p->status->color() }}">{{ $p->status->label() }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" integrity="sha384-9nhczxUqK87bcKHh20fSQcTGD4qq5GhayNYSYWqwBkINBhOfQLg/P5HG5lF1urn4" crossorigin="anonymous"></script>
<script nonce="{{ $cspNonce ?? '' }}">
    Chart.defaults.font.family = 'Pretendard, system-ui, sans-serif';
    Chart.defaults.color = '#64748b';
    const monthly = @json($stats['monthly']);
    const methods = @json($stats['methods']);
    const won = (v) => v.toLocaleString('ko-KR') + '원';

    new Chart(document.getElementById('monthlyChart'), {
        data: {
            labels: monthly.labels,
            datasets: [
                { type: 'bar', label: '결제', data: monthly.paid, backgroundColor: '#6366f1', borderRadius: 6, maxBarThickness: 34 },
                { type: 'line', label: '환불', data: monthly.refunded, borderColor: '#f59e0b', backgroundColor: '#f59e0b', tension: .35, pointRadius: 3 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { align: 'end', labels: { usePointStyle: true, boxWidth: 8 } }, tooltip: { callbacks: { label: (c) => ` ${c.dataset.label}: ${won(c.raw)}` } } },
            scales: { x: { grid: { display: false } }, y: { grid: { color: '#eef1f6' }, ticks: { callback: (v) => (v / 10000).toLocaleString() + '만' } } },
        },
    });

    new Chart(document.getElementById('methodChart'), {
        type: 'doughnut',
        data: {
            labels: methods.map(m => m.label),
            datasets: [{ data: methods.map(m => m.count), backgroundColor: ['#6366f1', '#facc15', '#22c55e', '#38bdf8'], borderWidth: 0 }],
        },
        options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 14 } } } },
    });
</script>
@endpush
