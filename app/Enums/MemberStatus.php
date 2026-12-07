<?php

namespace App\Enums;

enum MemberStatus: string
{
    use HasOptions;

    case Active = 'active';
    case Dormant = 'dormant';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Active => '정상',
            self::Dormant => '휴면',
            self::Withdrawn => '탈퇴',
        };
    }

    /** Bootstrap 배지 색상 */
    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Dormant => 'secondary',
            self::Withdrawn => 'dark',
        };
    }
}
