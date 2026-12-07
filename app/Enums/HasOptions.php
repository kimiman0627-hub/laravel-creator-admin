<?php

namespace App\Enums;

trait HasOptions
{
    /** 셀렉트 박스용 [value => label] 목록 */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }
}
