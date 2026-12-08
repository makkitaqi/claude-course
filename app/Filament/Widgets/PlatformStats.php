<?php

namespace App\Filament\Widgets;

use App\Enums\SubmissionStatus;
use App\Models\Entitlement;
use App\Models\Lesson;
use App\Models\Submission;
use App\Models\User;
use App\Support\Arabic;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'نظرة عامة';

    protected function getStats(): array
    {
        // الأدوار على حارس web، واللوحة على حارس admin: يجب تمرير الحارس صراحة
        $students = User::role(User::ROLE_STUDENT, 'web');
        $newThisWeek = (clone $students)->where('created_at', '>=', now()->subDays(7))->count();

        $subscribers = Entitlement::active()->distinct()->count('user_id');

        $lessons = Lesson::count();
        $withoutVideo = Lesson::whereNull('video_id')->count();

        $pendingReviews = Submission::where('status', SubmissionStatus::Pending)->count();

        return [
            Stat::make('الطلاب المسجّلون', $students->count())
                ->description($newThisWeek > 0 ? "سجّل منهم {$newThisWeek} هذا الأسبوع" : 'لا تسجيلات جديدة هذا الأسبوع')
                ->icon(Heroicon::OutlinedUsers),

            Stat::make('الاشتراكات النشطة', Entitlement::active()->count())
                ->description($subscribers > 0 ? "لدى {$subscribers} من الطلاب" : 'لم يشترك أحد بعد')
                ->icon(Heroicon::OutlinedKey),

            Stat::make('الدروس', $lessons)
                ->description($withoutVideo > 0 ? Arabic::lessons($withoutVideo).' بدون فيديو' : 'كل الدروس مرتبطة بفيديو')
                ->descriptionColor($withoutVideo > 0 ? 'warning' : 'success')
                ->icon(Heroicon::OutlinedPlayCircle),

            Stat::make('بانتظار المراجعة', $pendingReviews)
                ->description($pendingReviews > 0 ? 'تنتظر ملاحظات الفريق' : 'لا توجد تسليمات جديدة')
                ->descriptionColor($pendingReviews > 0 ? 'warning' : 'gray')
                ->icon(Heroicon::OutlinedInboxArrowDown),
        ];
    }
}
