<?php

namespace App\Enums;

enum PaymentMethod: string
{
    use HasOptions;

    case Card = 'card';
    case KakaoPay = 'kakaopay';
    case NaverPay = 'naverpay';
    case Transfer = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::Card => '신용카드',
            self::KakaoPay => '카카오페이',
            self::NaverPay => '네이버페이',
            self::Transfer => '계좌이체',
        };
    }

    /** Bootstrap 배지 색상 */
    public function color(): string
    {
        return match ($this) {
            self::Card => 'primary',
            self::KakaoPay => 'warning',
            self::NaverPay => 'success',
            self::Transfer => 'info',
        };
    }
}
