<?php

namespace App\Enums;

enum PaymentStatus: string
{
    use HasOptions;

    case Paid = 'paid';
    case Refunded = 'refunded';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Paid => '결제완료',
            self::Refunded => '환불',
            self::Failed => '실패',
        };
    }

    /** Bootstrap 배지 색상 */
    public function color(): string
    {
        return match ($this) {
            self::Paid => 'success',
            self::Refunded => 'warning',
            self::Failed => 'danger',
        };
    }
}
