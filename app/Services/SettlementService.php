<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\SettlementStatus;
use App\Models\ActivityLog;
use App\Models\Creator;
use App\Models\Payment;
use App\Models\Settlement;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 크리에이터 월별 정산
 *
 * 정산금 = (결제금액 - 환불금액) - 플랫폼 수수료
 * 상태 흐름: 정산대기(pending) → 승인완료(approved) → 지급완료(paid)
 */
class SettlementService
{
    /** 정산 생성(재계산). 이미 승인/지급된 건은 건드리지 않는다. 반환값: 생성·갱신 건수 */
    public function generate(string $period): int
    {
        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfDay();
        $end = $start->copy()->endOfMonth();

        if ($start->greaterThanOrEqualTo(now()->startOfMonth())) {
            throw new DomainException('정산은 지난달까지만 생성할 수 있습니다.');
        }

        $count = DB::transaction(function () use ($period, $start, $end) {
            $rows = Payment::query()
                ->whereBetween('paid_at', [$start, $end])
                ->whereIn('status', [PaymentStatus::Paid, PaymentStatus::Refunded])
                ->selectRaw('creator_id, SUM(amount) AS gross, SUM(CASE WHEN status = ? THEN amount ELSE 0 END) AS refunded', [PaymentStatus::Refunded->value])
                ->groupBy('creator_id')
                ->get();

            $creators = Creator::whereIn('id', $rows->pluck('creator_id'))->get()->keyBy('id');
            $count = 0;

            foreach ($rows as $row) {
                $settlement = Settlement::firstOrNew(['creator_id' => $row->creator_id, 'period' => $period]);

                if ($settlement->exists && $settlement->status !== SettlementStatus::Pending) {
                    continue; // 확정된 정산은 재계산하지 않음
                }

                $settlement->fill($this->calculate((int) $row->gross, (int) $row->refunded, (float) $creators[$row->creator_id]->fee_rate));
                $settlement->status = SettlementStatus::Pending;
                $settlement->save();
                $count++;
            }

            ActivityLog::record('settlement.generate', "{$period} 정산 생성/재계산 ({$count}건)");

            return $count;
        });

        DashboardService::flush();

        return $count;
    }

    /** 정산 금액 계산 (원 단위 반올림) */
    public function calculate(int $gross, int $refunded, float $feeRate): array
    {
        $base = $gross - $refunded;
        $fee = (int) round($base * $feeRate / 100);

        return [
            'gross_amount' => $gross,
            'refund_amount' => $refunded,
            'fee_rate' => $feeRate,
            'fee_amount' => $fee,
            'net_amount' => $base - $fee,
        ];
    }

    public function approve(Settlement $settlement, User $approver): void
    {
        if ($settlement->status !== SettlementStatus::Pending) {
            throw new DomainException('정산대기 상태인 건만 승인할 수 있습니다.');
        }

        $settlement->update([
            'status' => SettlementStatus::Approved,
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        ActivityLog::record('settlement.approve', $this->describe($settlement, '승인'), $settlement);
        DashboardService::flush();
    }

    public function markPaid(Settlement $settlement): void
    {
        if ($settlement->status !== SettlementStatus::Approved) {
            throw new DomainException('승인완료 상태인 건만 지급 처리할 수 있습니다.');
        }

        $settlement->update(['status' => SettlementStatus::Paid, 'paid_at' => now()]);

        ActivityLog::record('settlement.pay', $this->describe($settlement, '지급 완료'), $settlement);
        DashboardService::flush();
    }

    private function describe(Settlement $settlement, string $verb): string
    {
        $settlement->loadMissing('creator');

        return sprintf('%s %s 정산 %s (%s원)', $settlement->period, $settlement->creator->channel_name, $verb, number_format($settlement->net_amount));
    }
}
