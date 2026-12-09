<?php

namespace App\Services;

use App\Enums\SubmissionStatus;
use App\Models\Course;
use App\Models\User;

/**
 * تقدّم الطالب في الدورة: الدروس المكتملة والتمارين المقبولة لكل مستوى وللدورة كاملة.
 * قرار المالك: الدورة مكتملة (وتصدر شهادتها) عند إكمال كل الدروس وقبول كل التمارين.
 */
class CourseProgress
{
    /**
     * @return array{lessons_total: int, lessons_done: int, exercises_total: int, exercises_approved: int, complete: bool,
     *     levels: array<int, array{lessons_total: int, lessons_done: int, exercises_total: int, exercises_approved: int, complete: bool}>}
     */
    public function for(User $user, Course $course): array
    {
        $levels = $course->levels()->with(['modules.lessons:id,module_id', 'modules.exercises:id,module_id'])->get();
        $done = $user->lessonProgress()->whereNotNull('completed_at')->pluck('lesson_id')->flip();
        $approved = $user->submissions()->where('status', SubmissionStatus::Approved)->pluck('exercise_id')->flip();

        $perLevel = $levels->mapWithKeys(function ($level) use ($done, $approved) {
            $lessons = $level->modules->flatMap->lessons->pluck('id');
            $exercises = $level->modules->flatMap->exercises->pluck('id');

            $row = [
                'lessons_total' => $lessons->count(),
                'lessons_done' => $lessons->filter(fn ($id) => $done->has($id))->count(),
                'exercises_total' => $exercises->count(),
                'exercises_approved' => $exercises->filter(fn ($id) => $approved->has($id))->count(),
            ];
            $row['complete'] = $row['lessons_total'] > 0
                && $row['lessons_done'] === $row['lessons_total']
                && $row['exercises_approved'] === $row['exercises_total'];

            return [$level->id => $row];
        });

        $sum = fn (string $key): int => (int) $perLevel->sum($key);

        return [
            'lessons_total' => $sum('lessons_total'),
            'lessons_done' => $sum('lessons_done'),
            'exercises_total' => $sum('exercises_total'),
            'exercises_approved' => $sum('exercises_approved'),
            'complete' => $perLevel->isNotEmpty() && $perLevel->every(fn ($row) => $row['complete']),
            'levels' => $perLevel->all(),
        ];
    }
}
