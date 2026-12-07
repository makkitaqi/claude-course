<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Filament\Resources\Levels\LevelResource;
use App\Filament\Resources\Levels\Schemas\LevelForm;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LevelsRelationManager extends RelationManager
{
    protected static string $relationship = 'levels';

    protected static ?string $title = 'المستويات';

    protected static ?string $modelLabel = 'مستوى';

    protected static ?string $pluralModelLabel = 'المستويات';

    public function form(Schema $schema): Schema
    {
        return $schema->components(LevelForm::fields(withCourse: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->reorderable('position')
            ->defaultSort('position')
            ->description('اسحب الصفوف لتغيير ترتيب المستويات.')
            ->columns([
                TextColumn::make('position')->label('#'),
                TextColumn::make('title')->label('المستوى'),
                TextColumn::make('price')->label('السعر')->money('SAR', locale: 'ar'),
                TextColumn::make('unlock_threshold')->label('نسبة فتح التالي')->suffix('٪'),
                TextColumn::make('modules_count')->label('الوحدات')->counts('modules'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('فتح')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (Model $record): string => LevelResource::getUrl('edit', ['record' => $record])),
                DeleteAction::make(),
            ]);
    }
}
