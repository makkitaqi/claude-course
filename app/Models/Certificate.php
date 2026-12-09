<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * شهادة إتمام الدورة كاملة (قرار المالك). الرقم التسلسلي يتحقق منه أي شخص من صفحة عامة.
 */
#[Fillable(['user_id', 'course_id', 'level_id', 'serial', 'issued_at', 'pdf_path'])]
class Certificate extends Model
{
    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function verifyUrl(): string
    {
        return route('certificates.verify', $this->serial);
    }
}
