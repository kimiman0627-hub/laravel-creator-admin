<?php

namespace App\Enums;

enum SettlementStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Approved = 'approved';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Pending => '정산대기',
            self::Approved => '승인완료',
            self::Paid => '지급완료',
        };
    }

    /** Bootstrap 배지 색상 */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Approved => 'primary',
            self::Paid => 'success',
        };
    }
}
