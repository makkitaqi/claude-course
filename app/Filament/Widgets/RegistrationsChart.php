<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class RegistrationsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'تسجيلات الطلاب';

    protected ?string $description = 'آخر 30 يوماً';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $start = CarbonImmutable::today()->subDays(29);

        $perDay = User::students()
            ->where('created_at', '>=', $start)
            ->pluck('created_at')
            ->countBy(fn ($date) => $date->toDateString());

        $labels = [];
        $values = [];

        for ($day = $start; $day->lte(CarbonImmutable::today()); $day = $day->addDay()) {
            $labels[] = $day->translatedFormat('j M');
            $values[] = $perDay->get($day->toDateString(), 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'طلاب جدد',
                    'data' => $values,
                    'borderColor' => '#c4511c',
                    'backgroundColor' => 'rgba(236, 109, 50, 0.12)',
                    'pointBackgroundColor' => '#c4511c',
                    'pointRadius' => 0,
                    'pointHoverRadius' => 5,
                    'borderWidth' => 2.5,
                    'fill' => true,
                    'cubicInterpolationMode' => 'monotone',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        $font = ['family' => 'Alexandria, system-ui, sans-serif', 'size' => 12];

        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0, 'font' => $font], 'grid' => ['color' => 'rgba(28, 20, 16, 0.06)']],
                'x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 6, 'font' => $font]],
            ],
        ];
    }
}
