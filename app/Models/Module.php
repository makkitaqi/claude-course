<?php

namespace App\Models;

use App\Models\Concerns\HasPosition;
use Database\Factories\ModuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['level_id', 'title', 'position', 'live_session_url'])]
class Module extends Model
{
    /** @use HasFactory<ModuleFactory> */
    use HasFactory, HasPosition, SoftDeletes;

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    public function positionParentColumn(): string
    {
        return 'level_id';
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->ordered();
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }
}
