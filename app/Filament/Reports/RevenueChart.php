<?php

namespace App\Filament\Reports;

use App\Enums\OrderStatus;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected ?string $heading = 'الإيرادات الشهرية';

    protected static bool $isLazy = false;

    protected ?string $description = 'آخر ستة أشهر، بالريال شاملة الضريبة';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $months = collect(range(5, 0))->map(fn (int $i) => CarbonImmutable::now()->startOfMonth()->subMonths($i));

        $totals = Order::where('status', OrderStatus::Paid)
            ->where('paid_at', '>=', $months->first())
            ->get(['total', 'paid_at'])
            ->groupBy(fn (Order $order) => $order->paid_at->format('Y-m'))
            ->map(fn ($orders) => round($orders->sum('total'), 2));

        return [
            'datasets' => [[
                'label' => 'الإيرادات',
                'data' => $months->map(fn ($month) => $totals[$month->format('Y-m')] ?? 0)->all(),
                'backgroundColor' => '#c4511c',
                'borderRadius' => 8,
                'maxBarThickness' => 42,
            ]],
            'labels' => $months->map(fn ($month) => $month->translatedFormat('F'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
            'font' => ['family' => 'Alexandria'],
        ];
    }
}
