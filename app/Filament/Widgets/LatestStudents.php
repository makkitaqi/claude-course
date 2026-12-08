<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestStudents extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('أحدث الطلاب')
            ->description('آخر من أنشأ حساباً في المنصة.')
            // الأدوار على حارس web، واللوحة على حارس admin: يجب تمرير الحارس صراحة
            ->query(fn () => User::role(User::ROLE_STUDENT, 'web')->latest()->latest('id'))
            ->columns([
                TextColumn::make('name')
                    ->label('الاسم')
                    ->weight('medium')
                    ->description(fn (User $record): string => $record->email),
                TextColumn::make('phone')
                    ->label('الجوال')
                    ->extraAttributes(['dir' => 'ltr', 'style' => 'text-align: end']),
                IconColumn::make('email_verified_at')
                    ->label('البريد مفعّل')
                    ->boolean()
                    ->falseIcon(Heroicon::OutlinedClock)
                    ->falseColor('gray')
                    ->tooltip(fn (User $record): ?string => $record->hasVerifiedEmail() ? null : 'بانتظار التفعيل')
                    ->getStateUsing(fn (User $record): bool => $record->hasVerifiedEmail()),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('سجّل')
                    ->since()
                    ->dateTimeTooltip('j F Y، H:i'),
            ])
            ->paginated([5])
            ->defaultPaginationPageOption(5)
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateHeading('لا يوجد طلاب بعد')
            ->emptyStateDescription('يظهر هنا كل طالب ينشئ حساباً من صفحة التسجيل.');
    }
}
