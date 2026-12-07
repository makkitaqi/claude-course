<?php

namespace App\Filament\Resources\Modules\Tables;

use App\Models\Level;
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

class ModulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // ترتيب المنهج: حسب ترتيب المستوى ثم ترتيب الوحدة داخله
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->orderBy(Level::select('position')->whereColumn('levels.id', 'modules.level_id'))
                ->orderBy('position'))
            ->columns([
                TextColumn::make('title')->label('الوحدة')->searchable(),
                TextColumn::make('level.title')->label('المستوى'),
                TextColumn::make('position')->label('الترتيب في المستوى'),
                TextColumn::make('lessons_count')->label('الدروس')->counts('lessons'),
                TextColumn::make('exercises_count')->label('التمارين')->counts('exercises'),
            ])
            ->filters([
                SelectFilter::make('level')->label('المستوى')->relationship('level', 'title'),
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
