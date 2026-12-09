<?php

namespace App\Filament\Pages;

use App\Enums\SubmissionStatus;
use App\Filament\Reports\ReportStats;
use App\Filament\Reports\RevenueChart;
use App\Models\Entitlement;
use App\Models\LessonProgress;
use App\Models\Submission;
use App\Services\Checkout;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

/**
 * التقارير: الإيرادات والمشتركون، ونسب إكمال كل مستوى، والدروس التي يتوقف عندها أكثر الطلاب.
 */
class Reports extends Page
{
    protected string $view = 'filament.pages.reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'المتابعة';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'التقارير';

    protected function getHeaderWidgets(): array
    {
        return [ReportStats::class, RevenueChart::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    /**
     * لكل مستوى: المشتركون، ومن بدأ، ومن أكمل الدروس، ومن أكمل المستوى (الدروس والتمارين المقبولة).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function levelCompletion(): Collection
    {
        $course = app(Checkout::class)->course();

        return ($course?->levels()->with(['modules.lessons:id,module_id', 'modules.exercises:id,module_id'])->get() ?? collect())
            ->map(function ($level) {
                $lessonIds = $level->modules->flatMap->lessons->pluck('id');
                $exerciseIds = $level->modules->flatMap->exercises->pluck('id');
                $students = Entitlement::active()->where('level_id', $level->id)->pluck('user_id');

                $lessonsDone = LessonProgress::whereIn('user_id', $students)->whereIn('lesson_id', $lessonIds)->whereNotNull('completed_at')
                    ->selectRaw('user_id, count(*) as done')->groupBy('user_id')->pluck('done', 'user_id');
                $exercisesDone = Submission::whereIn('user_id', $students)->whereIn('exercise_id', $exerciseIds)->where('status', SubmissionStatus::Approved)
                    ->selectRaw('user_id, count(distinct exercise_id) as done')->groupBy('user_id')->pluck('done', 'user_id');

                $finishedLessons = $students->filter(fn ($id) => ($lessonsDone[$id] ?? 0) >= $lessonIds->count() && $lessonIds->isNotEmpty());

                return [
                    'title' => $level->title,
                    'students' => $students->count(),
                    'started' => $lessonsDone->count(),
                    'lessons' => $finishedLessons->count(),
                    'complete' => $finishedLessons->filter(fn ($id) => ($exercisesDone[$id] ?? 0) >= $exerciseIds->count())->count(),
                ];
            });
    }

    /**
     * الدروس التي يتوقف عندها أكثر الطلاب: الفرق بين من أكمل الدرس السابق ومن أكمل هذا الدرس.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function dropOff(): Collection
    {
        $course = app(Checkout::class)->course();

        if (! $course) {
            return collect();
        }

        $levels = $course->levels()->with('modules.lessons:id,module_id,title,position')->get();
        $lessons = $levels->flatMap(fn ($level) => $level->modules->flatMap(fn ($module) => $module->lessons->map(fn ($lesson) => [
            'id' => $lesson->id, 'title' => $lesson->title, 'where' => "{$level->title} ← {$module->title}",
        ])))->values();

        $students = Entitlement::active()->whereIn('level_id', $levels->pluck('id'))->distinct()->pluck('user_id');

        if ($students->isEmpty()) {
            return collect();
        }

        $completions = LessonProgress::whereIn('user_id', $students)->whereNotNull('completed_at')
            ->selectRaw('lesson_id, count(*) as done')->groupBy('lesson_id')->pluck('done', 'lesson_id');

        $previous = $students->count();

        return $lessons->map(function (array $lesson) use ($completions, &$previous) {
            $done = (int) ($completions[$lesson['id']] ?? 0);
            $row = $lesson + ['done' => $done, 'stopped' => max($previous - $done, 0), 'before' => $previous];
            $previous = $done;

            return $row;
        })->filter(fn ($row) => $row['stopped'] > 0)->sortByDesc('stopped')->take(5)->values();
    }
}
