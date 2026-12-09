<?php

namespace App\Filament\Reports;

use App\Enums\OrderStatus;
use App\Enums\SubmissionStatus;
use App\Models\Certificate;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\Submission;
use App\Support\Money;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReportStats extends StatsOverviewWidget
{
    protected ?string $pollingInterval = null;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $paid = Order::where('status', OrderStatus::Paid);
        $monthStart = now()->startOfMonth();

        $subscribers = Entitlement::active()->distinct('user_id')->count('user_id');
        $newSubscribers = Entitlement::where('granted_at', '>=', $monthStart)->distinct('user_id')->count('user_id');
        $certificates = Certificate::whereNotNull('course_id')->count();
        $pending = Submission::where('status', SubmissionStatus::Pending)->count();

        return [
            Stat::make('الإيرادات', Money::format((clone $paid)->sum('total')).' ر.س')
                ->description('هذا الشهر '.Money::format((clone $paid)->where('paid_at', '>=', $monthStart)->sum('total')).' ر.س')
                ->icon(Heroicon::OutlinedBanknotes)
                ->color('success')
                ->extraAttributes(['class' => 'stat-tone-emerald']),
            Stat::make('المشتركون', (string) $subscribers)
                ->description($newSubscribers > 0 ? "منهم {$newSubscribers} هذا الشهر" : 'لا جديد هذا الشهر')
                ->icon(Heroicon::OutlinedUsers)
                ->color('primary')
                ->extraAttributes(['class' => 'stat-tone-brand']),
            Stat::make('الشهادات الصادرة', (string) $certificates)
                ->description($subscribers > 0 ? 'من '.$subscribers.' مشترك' : '—')
                ->icon(Heroicon::OutlinedAcademicCap)
                ->color('gray')
                ->extraAttributes(['class' => 'stat-tone-amber']),
            Stat::make('بانتظار المراجعة', (string) $pending)
                ->description($pending > 0 ? 'تمارين تنتظر ملاحظاتك' : 'لا تسليمات جديدة')
                ->icon(Heroicon::OutlinedInboxArrowDown)
                ->color($pending > 0 ? 'danger' : 'gray')
                ->extraAttributes(['class' => 'stat-tone-rose']),
        ];
    }
}
