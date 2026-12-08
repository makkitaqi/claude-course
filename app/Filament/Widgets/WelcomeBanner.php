<?php

namespace App\Filament\Widgets;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\Lessons\LessonResource;
use App\Filament\Resources\Levels\LevelResource;
use App\Models\Lesson;
use App\Models\Submission;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Support\Str;

class WelcomeBanner extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.welcome-banner';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $name = (string) Filament::auth()->user()?->name;

        return [
            'firstName' => Str::before(trim($name), ' ') ?: $name,
            'newStudents' => User::students()->where('created_at', '>=', now()->subDays(7))->count(),
            'pendingReviews' => Submission::where('status', SubmissionStatus::Pending)->count(),
            'lessonsWithoutVideo' => Lesson::whereNull('video_id')->count(),
            'createLessonUrl' => LessonResource::getUrl('create'),
            'levelsUrl' => LevelResource::getUrl(),
        ];
    }
}
