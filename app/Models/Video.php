<?php

namespace App\Models;

use App\Enums\VideoStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * فيديو عند مزوّد البث. لا يُخزَّن أي رابط عام؛ رابط التشغيل الموقّع يُولَّد عند الطلب.
 */
#[Fillable(['provider', 'provider_video_id', 'status', 'duration_seconds'])]
class Video extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => VideoStatus::class,
            'duration_seconds' => 'integer',
        ];
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }
}
