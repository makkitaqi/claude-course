<?php

namespace App\Filament\Resources\Levels\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LevelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->orderBy('course_id')->orderBy('position'))
            ->columns([
                TextColumn::make('position')->label('#'),
                TextColumn::make('title')->label('المستوى')->searchable(),
                TextColumn::make('course.title')->label('الدورة')->toggleable(),
                TextColumn::make('price')->label('السعر')->money('SAR', locale: 'ar')->sortable(),
                TextColumn::make('unlock_threshold')->label('نسبة فتح التالي')->suffix('٪'),
                TextColumn::make('modules_count')->label('الوحدات')->counts('modules'),
                TextColumn::make('lessons_count')->label('الدروس')->counts('lessons'),
            ])
            ->filters([
                SelectFilter::make('course')->label('الدورة')->relationship('course', 'title'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
