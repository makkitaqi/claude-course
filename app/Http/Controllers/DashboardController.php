<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * لوحة التعلم: نظرة سريعة على تقدم الطالب من بياناته الفعلية
     * (الدروس المكتملة، التمارين المقبولة، المستويات المتاحة، الشهادات).
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $course = Course::published()
            ->with([
                'levels' => fn ($q) => $q->withCount('modules'),
                'levels.lessons',
                'levels.modules.lessons:id,module_id,title,position',
                'levels.modules.exercises:id,module_id',
            ])
            ->oldest()
            ->first();

        $completedLessonIds = $user->lessonProgress()->whereNotNull('completed_at')->pluck('lesson_id');
        $entitledLevelIds = $user->entitlements()->active()->pluck('level_id');
        $certifiedLevelIds = $user->certificates()->pluck('level_id');
        $approvedExercises = $user->submissions()->where('status', SubmissionStatus::Approved)->distinct('exercise_id')->count('exercise_id');

        $levels = ($course?->levels ?? collect())->map(function ($level) use ($completedLessonIds, $entitledLevelIds, $certifiedLevelIds) {
            $total = $level->lessons->count();
            $done = $level->lessons->pluck('id')->intersect($completedLessonIds)->count();

            return (object) [
                'model' => $level,
                'lessons_total' => $total,
                'lessons_done' => $done,
                'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
                'status' => match (true) {
                    $certifiedLevelIds->contains($level->id) => 'completed',
                    $entitledLevelIds->contains($level->id) => 'enrolled',
                    default => 'not_enrolled',
                },
            ];
        });

        $modules = ($course?->levels ?? collect())->flatMap->modules;

        $nextLesson = $modules->flatMap->lessons->first(fn (Lesson $lesson) => ! $completedLessonIds->contains($lesson->id));
        $nextLessonModule = $nextLesson ? $modules->firstWhere('id', $nextLesson->module_id) : null;

        return view('dashboard', [
            'user' => $user,
            'course' => $course,
            'levels' => $levels,
            'nextLesson' => $nextLesson,
            'nextLessonModule' => $nextLessonModule,
            'nextLessonLevel' => $nextLessonModule ? $course->levels->firstWhere('id', $nextLessonModule->level_id) : null,
            'liveSessions' => $modules->filter(fn ($module) => filled($module->live_session_url)),
            'stats' => [
                'lessons' => [$levels->sum('lessons_done'), $levels->sum('lessons_total')],
                'exercises' => [$approvedExercises, $modules->sum(fn ($m) => $m->exercises->count())],
                'levels' => [$levels->whereIn('status', ['enrolled', 'completed'])->count(), $levels->count()],
                'certificates' => [$certifiedLevelIds->count(), $levels->count()],
            ],
        ]);
    }
}
