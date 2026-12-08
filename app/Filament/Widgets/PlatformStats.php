<?php

namespace App\Filament\Widgets;

use App\Enums\SubmissionStatus;
use App\Models\Entitlement;
use App\Models\Lesson;
use App\Models\Submission;
use App\Models\User;
use App\Support\Arabic;
use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Collection;

class PlatformStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $students = User::students();
        $weekStart = CarbonImmutable::today()->subDays(6);

        $newThisWeek = (clone $students)->where('created_at', '>=', $weekStart)->count();
        $subscribers = Entitlement::active()->distinct()->count('user_id');

        $lessons = Lesson::count();
        $withoutVideo = Lesson::whereNull('video_id')->count();

        $pendingReviews = Submission::where('status', SubmissionStatus::Pending)->count();

        return [
            Stat::make('الطلاب', $students->count())
                ->description($newThisWeek > 0 ? "منهم {$newThisWeek} هذا الأسبوع" : 'لا جديد هذا الأسبوع')
                ->descriptionIcon($newThisWeek > 0 ? Heroicon::ArrowTrendingUp : null)
                ->color('primary')
                ->chart($this->dailyCounts((clone $students)->where('created_at', '>=', $weekStart)->pluck('created_at'), $weekStart))
                ->icon(Heroicon::OutlinedUsers)
                ->extraAttributes(['class' => 'stat-tone-brand']),

            Stat::make('الاشتراكات', Entitlement::active()->count())
                ->description($subscribers > 0 ? "لدى {$subscribers} من الطلاب" : 'لم يشترك أحد بعد')
                ->color('success')
                ->chart($this->dailyCounts(Entitlement::where('granted_at', '>=', $weekStart)->pluck('granted_at'), $weekStart))
                ->icon(Heroicon::OutlinedKey)
                ->extraAttributes(['class' => 'stat-tone-emerald']),

            Stat::make('الدروس', $lessons)
                ->description($withoutVideo > 0 ? Arabic::lessons($withoutVideo).' بلا فيديو' : 'كلها مرتبطة بفيديو')
                ->descriptionColor($withoutVideo > 0 ? 'warning' : 'success')
                ->descriptionIcon($withoutVideo > 0 ? Heroicon::ExclamationTriangle : Heroicon::CheckCircle)
                ->icon(Heroicon::OutlinedPlayCircle)
                ->extraAttributes(['class' => 'stat-tone-amber']),

            Stat::make('للمراجعة', $pendingReviews)
                ->description($pendingReviews > 0 ? 'تسليمات تنتظر ملاحظاتك' : 'لا تسليمات جديدة')
                ->descriptionColor($pendingReviews > 0 ? 'danger' : 'gray')
                ->color($pendingReviews > 0 ? 'danger' : 'gray')
                ->chart($this->dailyCounts(Submission::where('created_at', '>=', $weekStart)->pluck('created_at'), $weekStart))
                ->icon(Heroicon::OutlinedInboxArrowDown)
                ->extraAttributes(['class' => 'stat-tone-rose']),
        ];
    }

    /**
     * عدد السجلات في كل يوم من الأيام السبعة الأخيرة، لخط الاتجاه الصغير أسفل البطاقة.
     *
     * @param  Collection<int, \DateTimeInterface>  $dates
     * @return array<int, int>
     */
    private function dailyCounts(Collection $dates, CarbonImmutable $from): array
    {
        $perDay = $dates->countBy(fn ($date) => $date->format('Y-m-d'));

        return collect(range(0, 6))
            ->map(fn (int $offset) => $perDay->get($from->addDays($offset)->toDateString(), 0))
            ->all();
    }
}
