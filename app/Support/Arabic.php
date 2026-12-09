<?php

namespace App\Support;

/**
 * صياغة العدد مع المعدود حسب قواعد العربية:
 * 1 → «درس واحد»، 2 → «درسان»، 3-10 → «5 دروس»، 11-99 → «12 درساً»، 100+ → «100 درس».
 */
final class Arabic
{
    /**
     * @param  array{0: string, 1: string, 2: string, 3: string, 4: string}  $forms
     *                                                                               [المفرد مع «واحد»، المثنى، الجمع (3-10)، التمييز المنصوب (11-99)، المفرد (100+ و0)]
     */
    public static function count(int $n, array $forms): string
    {
        [$one, $two, $few, $many, $hundred] = $forms;

        $mod100 = $n % 100;

        return match (true) {
            $n === 1 => $one,
            $n === 2 => $two,
            $mod100 >= 3 && $mod100 <= 10 => "{$n} {$few}",
            $mod100 >= 11 && $mod100 <= 99 => "{$n} {$many}",
            default => "{$n} {$hundred}",
        };
    }

    public static function lessons(int $n): string
    {
        return self::count($n, ['درس واحد', 'درسان', 'دروس', 'درساً', 'درس']);
    }

    public static function modules(int $n): string
    {
        return self::count($n, ['وحدة واحدة', 'وحدتان', 'وحدات', 'وحدة', 'وحدة']);
    }

    public static function levels(int $n): string
    {
        return self::count($n, ['مستوى واحد', 'مستويان', 'مستويات', 'مستوى', 'مستوى']);
    }

    /**
     * مدة الدرس بالدقائق مقرّبة (أقل من دقيقة تُعدّ دقيقة).
     */
    public static function minutes(int $seconds): string
    {
        return self::count(max(1, (int) round($seconds / 60)), ['دقيقة واحدة', 'دقيقتان', 'دقائق', 'دقيقة', 'دقيقة']);
    }
}
