<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\SettlementStatus;
use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\Settlement;
use DomainException;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * 결제 환불.
     * - 동시에 두 번 환불되지 않도록 행 잠금(lockForUpdate) 후 상태 재확인
     * - 해당 월 정산이 이미 승인/지급되었으면 환불 불가 (정산 금액이 틀어지는 것 방지)
     */
    public function refund(Payment $payment, string $reason): Payment
    {
        $payment = DB::transaction(function () use ($payment, $reason) {
            /** @var Payment $locked */
            $locked = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentStatus::Paid) {
                throw new DomainException('결제완료 상태인 건만 환불할 수 있습니다.');
            }

            $period = $locked->paid_at->format('Y-m');
            $settlementClosed = Settlement::where('creator_id', $locked->creator_id)
                ->where('period', $period)
                ->where('status', '!=', SettlementStatus::Pending)
                ->exists();

            if ($settlementClosed) {
                throw new DomainException("{$period} 정산이 이미 승인되어 환불할 수 없습니다. 다음 달 정산에서 차감 처리해 주세요.");
            }

            $locked->update([
                'status' => PaymentStatus::Refunded,
                'refunded_at' => now(),
                'refund_reason' => $reason,
            ]);

            ActivityLog::record(
                'payment.refund',
                sprintf('주문 %s 환불 (%s원) - %s', $locked->order_no, number_format($locked->amount), $reason),
                $locked,
            );

            return $locked;
        });

        DashboardService::flush();

        return $payment;
    }
}
