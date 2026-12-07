<?php

namespace App\Rules;

use App\Support\SaudiPhone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * يتحقق أن القيمة رقم جوال سعودي بعد التوحيد (+9665XXXXXXXX).
 * يُفترض أن القيمة وُحّدت بـ SaudiPhone::normalize قبل التحقق.
 */
class SaudiMobile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! SaudiPhone::isValid(is_string($value) ? $value : null)) {
            $fail('أدخل رقم جوال سعودي صحيحاً يبدأ بـ 05، مثل 0512345678.');
        }
    }
}
