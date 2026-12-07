<?php

namespace App\Support;

/**
 * توحيد أرقام الجوال السعودية إلى الصيغة +9665XXXXXXXX.
 * يقبل: 05XXXXXXXX و 5XXXXXXXX و +9665XXXXXXXX و 009665XXXXXXXX و 9665XXXXXXXX،
 * مع المسافات والشرطات، والأرقام العربية (٠-٩) والفارسية (۰-۹).
 */
final class SaudiPhone
{
    private const NORMALIZED_PATTERN = '/^\+9665\d{8}$/';

    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = strtr($value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        $digits = preg_replace('/[\s\-\.\(\)\x{200E}\x{200F}]+/u', '', $digits) ?? '';

        if (preg_match('/^(?:\+|00)?966(5\d{8})$/', $digits, $m) || preg_match('/^0?(5\d{8})$/', $digits, $m)) {
            return '+966'.$m[1];
        }

        return null;
    }

    public static function isValid(?string $value): bool
    {
        return is_string($value) && preg_match(self::NORMALIZED_PATTERN, $value) === 1;
    }

    /**
     * للعرض: 05X XXX XXXX
     */
    public static function display(?string $value): ?string
    {
        if (! self::isValid($value)) {
            return $value;
        }

        $local = '0'.substr($value, 4);

        return substr($local, 0, 3).' '.substr($local, 3, 3).' '.substr($local, 6);
    }
}
