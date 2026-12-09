<?php

namespace App\Models;

use App\Models\Concerns\HasPosition;
use App\Services\Checkout;
use Database\Factories\LevelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['course_id', 'title', 'description', 'position', 'price', 'unlock_threshold'])]
class Level extends Model
{
    /** @use HasFactory<LevelFactory> */
    use HasFactory, HasPosition, SoftDeletes;

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'price' => 'decimal:2',
            'unlock_threshold' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // من اشترك في الدورة يحصل على أي مستوى يُضاف إليها لاحقاً
        static::created(fn (Level $level) => app(Checkout::class)->extendToNewLevel($level));

        static::creating(function (Level $level): void {
            $level->unlock_threshold ??= config('platform.unlock_threshold');
        });
    }

    public function positionParentColumn(): string
    {
        return 'course_id';
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->ordered();
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Module::class);
    }

    public function exercises(): HasManyThrough
    {
        return $this->hasManyThrough(Exercise::class, Module::class);
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(Entitlement::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
