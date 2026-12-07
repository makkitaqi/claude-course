<?php

namespace App\Filament\Widgets;

use App\Models\Lesson;
use App\Models\Level;
use App\Models\Module;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStats extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        return [
            Stat::make('الطلاب المسجّلون', User::role(User::ROLE_STUDENT, 'web')->count()),
            Stat::make('المستويات', Level::count()),
            Stat::make('الوحدات', Module::count()),
            Stat::make('الدروس', Lesson::count()),
        ];
    }
}
