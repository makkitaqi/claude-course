<?php

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;

class LessonPolicy
{
    /**
     * الدرس التعريفي المجاني مفتوح للجميع، وغيره لمن اشترك في مستواه.
     */
    public function view(?User $user, Lesson $lesson): bool
    {
        if ($lesson->is_free_preview) {
            return true;
        }

        return $user?->canWatch($lesson) ?? false;
    }
}
