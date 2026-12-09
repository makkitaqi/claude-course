<?php

namespace App\Support;

/**
 * عرض المبالغ بالريال: بلا كسور إن كان المبلغ صحيحاً، وبخانتين إن لم يكن.
 */
final class Money
{
    public static function format(float|string|null $amount): string
    {
        $amount = round((float) $amount, 2);

        return number_format($amount, floor($amount) == $amount ? 0 : 2);
    }
}
