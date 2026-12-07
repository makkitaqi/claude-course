<?php

namespace App\Models;

use App\Models\Concerns\HasPosition;
use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['module_id', 'title', 'summary', 'position', 'video_id', 'duration_seconds', 'is_free_preview', 'resources'])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory, HasPosition, SoftDeletes;

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'duration_seconds' => 'integer',
            'is_free_preview' => 'boolean',
            'resources' => 'array',
        ];
    }

    public function positionParentColumn(): string
    {
        return 'module_id';
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(VideoAccessLog::class);
    }
}
