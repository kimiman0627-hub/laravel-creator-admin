<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SettlementStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Creator;
use App\Models\Payment;
use App\Models\Settlement;
use App\Models\Subscription;
use App\Support\Sql;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * 대시보드 집계.
 * 집계 쿼리가 무거우므로 10분간 캐싱하고, 환불·정산 등 데이터가 바뀌면 캐시를 비운다.
 * (운영 환경에서는 CACHE_STORE=redis 로 Redis 캐시 사용)
 */
class DashboardService
{
    public const CACHE_KEY = 'dashboard.stats';

    public function stats(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addMinutes(10), fn () => $this->build());
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function build(): array
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        // 전월 같은 기간(1일 ~ 오늘과 같은 날짜)과 비교
        $prevStart = $monthStart->copy()->subMonthNoOverflow();
        $prevEnd = $now->copy()->subMonthNoOverflow();

        $revenue = $this->paidSum($monthStart, $now);
        $prevRevenue = $this->paidSum($prevStart, $prevEnd);

        return [
            'revenue' => $revenue,
            'revenue_growth' => $prevRevenue > 0 ? round(($revenue - $prevRevenue) / $prevRevenue * 100, 1) : null,
            'today_count' => Payment::where('status', PaymentStatus::Paid)->where('paid_at', '>=', $now->copy()->startOfDay())->count(),
            'today_amount' => $this->paidSum($now->copy()->startOfDay(), $now),
            'active_subscriptions' => Subscription::where('status', SubscriptionStatus::Active)->count(),
            'new_subscriptions' => Subscription::where('started_at', '>=', $monthStart)->count(),
            'unsettled_amount' => (int) Settlement::whereIn('status', [SettlementStatus::Pending, SettlementStatus::Approved])->sum('net_amount'),
            'unsettled_count' => Settlement::whereIn('status', [SettlementStatus::Pending, SettlementStatus::Approved])->count(),
            'monthly' => $this->monthly($now),
            'methods' => $this->methodShare($monthStart, $now),
            'top_creators' => $this->topCreators($monthStart, $now),
            'generated_at' => $now->format('H:i'),
        ];
    }

    private function paidSum(Carbon $from, Carbon $to): int
    {
        return (int) Payment::where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$from, $to])->sum('amount');
    }

    /** 최근 12개월 월별 결제/환불 금액 */
    private function monthly(Carbon $now): array
    {
        $from = $now->copy()->startOfMonth()->subMonths(11);
        $ym = Sql::yearMonth('paid_at');

        $rows = Payment::query()
            ->where('paid_at', '>=', $from)
            ->whereIn('status', [PaymentStatus::Paid, PaymentStatus::Refunded])
            ->selectRaw("{$ym} AS ym, status, SUM(amount) AS total")
            ->groupBy('ym', 'status')
            ->get();

        $labels = $paid = $refunded = [];
        for ($i = 0; $i < 12; $i++) {
            $key = $from->copy()->addMonths($i)->format('Y-m');
            $labels[] = $from->copy()->addMonths($i)->format('y.m');
            $paid[] = (int) $rows->first(fn ($r) => $r->ym === $key && $r->status === PaymentStatus::Paid)?->total;
            $refunded[] = (int) $rows->first(fn ($r) => $r->ym === $key && $r->status === PaymentStatus::Refunded)?->total;
        }

        return compact('labels', 'paid', 'refunded');
    }

    /** 이번 달 결제수단 비중 */
    private function methodShare(Carbon $from, Carbon $to): array
    {
        $rows = Payment::where('status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$from, $to])
            ->selectRaw('method, COUNT(*) AS cnt')
            ->groupBy('method')
            ->pluck('cnt', 'method');

        return collect(PaymentMethod::cases())->map(fn (PaymentMethod $m) => [
            'label' => $m->label(),
            'count' => (int) ($rows[$m->value] ?? 0),
        ])->all();
    }

    /** 이번 달 매출 상위 크리에이터 */
    private function topCreators(Carbon $from, Carbon $to): array
    {
        return Creator::query()
            ->withSum(['payments as revenue' => fn ($q) => $q->where('status', PaymentStatus::Paid)->whereBetween('paid_at', [$from, $to])], 'amount')
            ->withCount(['subscriptions as subscribers' => fn ($q) => $q->where('status', SubscriptionStatus::Active)])
            ->get()
            // DB마다 NULL 정렬 순서가 달라(PostgreSQL은 DESC에서 NULL이 먼저) PHP에서 정렬
            ->sortByDesc(fn (Creator $c) => (int) $c->revenue)
            ->take(5)
            ->values()
            ->map(fn (Creator $c) => [
                'id' => $c->id,
                'channel_name' => $c->channel_name,
                'category' => $c->category,
                'revenue' => (int) $c->revenue,
                'subscribers' => $c->subscribers,
            ])->all();
    }
}
