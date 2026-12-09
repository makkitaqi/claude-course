<?php

namespace App\Http\Controllers;

use App\Enums\VideoStatus;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Services\Certificates;
use App\Services\CloudflareStream;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class LessonController extends Controller
{
    // يُعدّ الدرس مكتملاً تلقائياً عند مشاهدة هذه النسبة من مدته
    public const COMPLETE_RATIO = 0.9;

    /**
     * صفحة الدرس: المشغّل، ووصف الدرس ومرفقاته، وقائمة دروس المستوى.
     */
    public function show(Request $request, Lesson $lesson, CloudflareStream $stream): View|RedirectResponse|Response
    {
        $lesson->load(['module.level.course', 'video']);
        abort_unless($lesson->module?->level?->course?->is_published, 404);

        $user = $request->user();
        $level = $lesson->module->level;

        if (! $lesson->is_free_preview) {
            if (! $user) {
                return redirect()->guest(route('login'));
            }

            if (! $user->hasVerifiedEmail()) {
                return redirect()->route('verification.notice');
            }
        }

        $entitledLevelIds = $user?->entitledLevelIds() ?? collect();

        if (! $lesson->is_free_preview && ! $entitledLevelIds->contains($level->id)) {
            return response()->view('lessons.locked', ['title' => $lesson->title], 403);
        }

        $stream->refreshIfProcessing($lesson->video);

        $progress = $user?->lessonProgress()->where('lesson_id', $lesson->id)->first();
        $completedIds = $user?->lessonProgress()->whereNotNull('completed_at')->pluck('lesson_id') ?? collect();
        $courseLessons = $this->courseLessons($lesson);

        $playable = $lesson->video?->status === VideoStatus::Ready
            && filled(config('services.cloudflare_stream.customer_code'));

        $duration = $lesson->video?->duration_seconds ?: $lesson->duration_seconds;
        $resumeAt = $progress?->last_position_seconds ?? 0;
        $resumeAt = $resumeAt > 5 && (! $duration || $resumeAt < $duration - 15) ? $resumeAt : 0;

        $moduleLessons = $courseLessons->where('module_id', $lesson->module_id)->values();

        return view('lessons.show', [
            'lesson' => $lesson,
            'module' => $lesson->module,
            'level' => $level,
            'user' => $user,
            'playerUrl' => $playable ? $stream->playerUrl($lesson->video, array_filter(['startTime' => $resumeAt])) : null,
            'videoStatus' => $lesson->video?->status,
            'duration' => $duration,
            'isCompleted' => (bool) $progress?->completed_at,
            'completedIds' => $completedIds,
            'positionInModule' => $moduleLessons->search(fn (Lesson $item) => $item->id === $lesson->id) + 1,
            'moduleLessonCount' => $moduleLessons->count(),
            'nextLesson' => $this->nextAccessible($courseLessons, $lesson, $user, $entitledLevelIds),
            'sidebarModules' => $level->modules()->with(['lessons:id,module_id,title,position,is_free_preview,duration_seconds', 'exercises:id,module_id,title'])->get(),
            // حالة آخر تسليم لكل تمرين، لعرضها في قائمة الدروس
            'exerciseStatus' => $user
                ? $user->submissions()->latest()->latest('id')->get(['exercise_id', 'status'])->unique('exercise_id')->pluck('status', 'exercise_id')
                : collect(),
            // تمرين الوحدة يظهر بعد آخر دروسها
            'moduleExercise' => $moduleLessons->last()?->id === $lesson->id ? $lesson->module->exercises()->first() : null,
            'canWatch' => fn (Lesson $item): bool => $item->is_free_preview || $entitledLevelIds->contains($level->id),
            'levelEntitled' => $entitledLevelIds->contains($level->id),
        ]);
    }

    /**
     * يحفظ موضع المشاهدة أثناء التشغيل، ويكمل الدرس عند بلوغ 90٪ من مدته.
     */
    public function progress(Request $request, Lesson $lesson, Certificates $certificates): JsonResponse
    {
        Gate::authorize('view', $lesson);

        $data = $request->validate([
            'position' => ['required', 'integer', 'min:0', 'max:86400'],
            'duration' => ['nullable', 'integer', 'min:0', 'max:86400'],
        ]);

        $progress = LessonProgress::firstOrNew(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id]);
        $progress->last_position_seconds = $data['position'];

        $duration = $lesson->video?->duration_seconds ?: $lesson->duration_seconds ?: ($data['duration'] ?? 0);

        if (! $progress->completed_at && $duration > 0 && $data['position'] >= $duration * self::COMPLETE_RATIO) {
            $progress->completed_at = now();
        }

        $justCompleted = $progress->isDirty('completed_at') && $progress->completed_at !== null;
        $progress->save();

        if ($justCompleted) {
            $certificates->issueIfEligible($request->user(), $lesson->module->level->course);
        }

        return response()->json(['completed' => $progress->completed_at !== null]);
    }

    /**
     * زر «أكملت الدرس»: يسجّل الإكمال وينقل الطالب إلى الدرس التالي المتاح له.
     */
    public function complete(Request $request, Lesson $lesson, Certificates $certificates): RedirectResponse
    {
        Gate::authorize('view', $lesson);

        $user = $request->user();
        $progress = LessonProgress::firstOrNew(['user_id' => $user->id, 'lesson_id' => $lesson->id]);
        $progress->completed_at ??= now();
        $progress->save();

        $lesson->load('module.level.course');
        $certificates->issueIfEligible($user, $lesson->module->level->course);
        $next = $this->nextAccessible($this->courseLessons($lesson), $lesson, $user, $user->entitledLevelIds());

        return $next
            ? redirect()->route('lessons.show', $next)->with('status', "أحسنت، أكملت «{$lesson->title}». هذا درسك التالي.")
            : redirect()->route('lessons.show', $lesson)->with('status', 'أحسنت، أكملت الدرس.');
    }

    /**
     * دروس الدورة كلها بترتيب المنهج: المستوى ثم الوحدة ثم الدرس.
     *
     * @return Collection<int, Lesson>
     */
    private function courseLessons(Lesson $lesson): Collection
    {
        return $lesson->module->level->course
            ->levels()
            ->with('modules.lessons:id,module_id,title,position,is_free_preview')
            ->get()
            ->flatMap(fn ($level) => $level->modules->flatMap(
                fn ($module) => $module->lessons->each(fn (Lesson $item) => $item->setAttribute('level_id', $level->id)),
            ))
            ->values();
    }

    private function nextAccessible(Collection $courseLessons, Lesson $lesson, $user, Collection $entitledLevelIds): ?Lesson
    {
        $index = $courseLessons->search(fn (Lesson $item) => $item->id === $lesson->id);

        return $courseLessons
            ->slice($index + 1)
            ->first(fn (Lesson $item) => $item->is_free_preview || ($user && $entitledLevelIds->contains($item->level_id)));
    }
}
