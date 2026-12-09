<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * إعدادات يحررها المدير من اللوحة. القيمة مصفوفة JSON.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    /**
     * القيم المحفوظة فوق القيم الافتراضية (الحقل الفارغ يعود إلى الافتراضي).
     *
     * @param  array<string, mixed>  $defaults
     * @return array<string, mixed>
     */
    public static function read(string $key, array $defaults = []): array
    {
        $stored = (array) (static::where('key', $key)->first()?->value ?? []);

        return array_merge($defaults, array_filter($stored, fn ($value) => $value !== null && $value !== ''));
    }

    /**
     * @param  array<string, mixed>  $value
     */
    public static function write(string $key, array $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
