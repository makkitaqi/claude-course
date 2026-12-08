<?php

namespace App\Filament\Widgets;

use App\Models\Course;
use Filament\Widgets\ChartWidget;

class LessonsByLevelChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'الدروس حسب المستوى';

    protected ?string $description = 'توزيع محتوى الدورة المنشورة';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $levels = Course::query()
            ->with(['levels' => fn ($query) => $query->withCount('lessons')])
            ->oldest()
            ->first()
            ?->levels ?? collect();

        return [
            'datasets' => [
                [
                    'label' => 'الدروس',
                    'data' => $levels->pluck('lessons_count')->all(),
                    'backgroundColor' => ['#ec6d32', '#f59e0b', '#e11d48', '#10b981', '#0ea5e9', '#8b5cf6'],
                    'borderColor' => '#ffffff',
                    'borderWidth' => 3,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => $levels->pluck('title')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        $font = ['family' => 'Alexandria, system-ui, sans-serif', 'size' => 12];

        return [
            'cutout' => '68%',
            'plugins' => ['legend' => ['position' => 'bottom', 'rtl' => true, 'labels' => ['usePointStyle' => true, 'padding' => 16, 'font' => $font]]],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
