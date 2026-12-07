<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * ترتيب العناصر داخل أبيها (مستويات الدورة، وحدات المستوى، دروس الوحدة).
 * عند الإنشاء بدون position يوضع العنصر في آخر القائمة.
 *
 * @mixin Model
 */
trait HasPosition
{
    abstract public function positionParentColumn(): string;

    public static function bootHasPosition(): void
    {
        static::creating(function (Model $model): void {
            if (filled($model->position)) {
                return;
            }

            $column = $model->positionParentColumn();

            $model->position = (int) static::withTrashed()
                ->where($column, $model->{$column})
                ->max('position') + 1;
        });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('position')->orderBy('id');
    }
}
