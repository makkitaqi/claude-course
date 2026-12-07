<?php

namespace App\Models;

use App\Enums\EntitlementSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * حق الطالب في مشاهدة مستوى. هذا الجدول وحده يحدد ما يحق للطالب مشاهدته.
 */
#[Fillable(['user_id', 'level_id', 'source', 'order_id', 'granted_at', 'expires_at'])]
class Entitlement extends Model
{
    protected function casts(): array
    {
        return [
            'source' => EntitlementSource::class,
            'granted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }
}
