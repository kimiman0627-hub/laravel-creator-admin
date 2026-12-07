<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    use HasOptions;

    case Active = 'active';
    case Canceled = 'canceled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Active => '구독중',
            self::Canceled => '해지',
            self::Expired => '만료',
        };
    }

    /** Bootstrap 배지 색상 */
    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Canceled => 'secondary',
            self::Expired => 'dark',
        };
    }
}
