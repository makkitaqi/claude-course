<?php

namespace App\Http\Controllers;

use App\Enums\SubmissionStatus;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\Checkout;
use App\Services\CourseProgress;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * لوحة التعلم: نظرة سريعة على تقدم الطالب من بياناته الفعلية
     * (الدروس المكتملة، التمارين المقبولة، المستويات المتاحة، الشهادات).
     */
    public function __invoke(Request $request, Checkout $checkout, CourseProgress $courseProgress): View
    {
        $user = $request->user();

        $course = Course::published()
            ->with([
                'levels' => fn ($q) => $q->withCount('modules'),
                'levels.lessons',
                'levels.modules.lessons:id,module_id,title,position,is_free_preview',
                'levels.modules.exercises:id,module_id',
            ])
            ->oldest()
            ->first();

        $completedLessonIds = $user->lessonProgress()->whereNotNull('completed_at')->pluck('lesson_id');
        $entitledLevelIds = $user->entitlements()->active()->pluck('level_id');
        // المستوى مكتمل عند إكمال كل دروسه وقبول كل تمارينه
        $progress = $course ? $courseProgress->for($user, $course) : null;
        $completedLevelIds = collect($progress['levels'] ?? [])->filter(fn ($row) => $row['complete'])->keys();
        $certificate = $course ? $user->certificates()->where('course_id', $course->id)->first() : null;
        $approvedExercises = $user->submissions()->where('status', SubmissionStatus::Approved)->distinct('exercise_id')->count('exercise_id');

        $levels = ($course?->levels ?? collect())->map(function ($level) use ($completedLessonIds, $entitledLevelIds, $completedLevelIds) {
            $total = $level->lessons->count();
            $done = $level->lessons->pluck('id')->intersect($completedLessonIds)->count();
            $levelLessons = $level->modules->flatMap->lessons;

            return (object) [
                'model' => $level,
                // أول درس لم يكمله الطالب في مستوى مشترك فيه، ليتابع منه
                'resume' => $entitledLevelIds->contains($level->id)
                    ? ($levelLessons->first(fn (Lesson $lesson) => ! $completedLessonIds->contains($lesson->id)) ?? $levelLessons->first())
                    : null,
                'lessons_total' => $total,
                'lessons_done' => $done,
                'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
                'status' => match (true) {
                    $completedLevelIds->contains($level->id) => 'completed',
                    $entitledLevelIds->contains($level->id) => 'enrolled',
                    default => 'not_enrolled',
                },
            ];
        });

        $modules = ($course?->levels ?? collect())->flatMap->modules;

        // الدرس التالي: أول درس لم يكتمل من الدروس المتاحة للطالب (مجانية أو في مستوى مشترك فيه)
        $nextLesson = $modules->flatMap->lessons->first(fn (Lesson $lesson) => ! $completedLessonIds->contains($lesson->id)
            && ($lesson->is_free_preview || $entitledLevelIds->contains($modules->firstWhere('id', $lesson->module_id)?->level_id)));
        $nextLessonModule = $nextLesson ? $modules->firstWhere('id', $nextLesson->module_id) : null;

        $subscribed = $course && $checkout->hasAccess($user, $course);

        return view('dashboard', [
            'user' => $user,
            'course' => $course,
            'subscribed' => $subscribed,
            'progress' => $progress,
            'certificate' => $certificate,
            'subscribedSince' => $subscribed ? $user->entitlements()->active()->min('granted_at') : null,
            'forSale' => $checkout->isForSale($course),
            'levels' => $levels,
            'nextLesson' => $nextLesson,
            'nextLessonModule' => $nextLessonModule,
            'nextLessonLevel' => $nextLessonModule ? $course->levels->firstWhere('id', $nextLessonModule->level_id) : null,
            'liveSessions' => $modules->filter(fn ($module) => filled($module->live_session_url)),
            'stats' => [
                'lessons' => [$levels->sum('lessons_done'), $levels->sum('lessons_total')],
                'exercises' => [$approvedExercises, $modules->sum(fn ($m) => $m->exercises->count())],
                'levels' => [$levels->whereIn('status', ['enrolled', 'completed'])->count(), $levels->count()],
                'certificate' => [$certificate ? 1 : 0, 1],
            ],
        ]);
    }
}
