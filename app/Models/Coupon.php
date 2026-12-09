<?php

namespace App\Models;

use App\Enums\CouponType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'type', 'value', 'max_uses', 'used_count', 'expires_at'])]
class Coupon extends Model
{
    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * الكوبون يُحفظ بأحرف كبيرة وبلا مسافات، فيُطابق ما يكتبه الطالب بأي حالة.
     */
    protected function code(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : mb_strtoupper(trim($value)));
    }

    public function isUsable(): bool
    {
        return ! ($this->expires_at?->isPast() ?? false)
            && ($this->max_uses === null || $this->used_count < $this->max_uses);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
