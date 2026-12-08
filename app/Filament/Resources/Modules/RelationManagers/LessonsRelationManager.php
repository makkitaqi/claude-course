<?php

namespace App\Filament\Resources\Modules\RelationManagers;

use App\Filament\Resources\Lessons\Schemas\LessonForm;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LessonsRelationManager extends RelationManager
{
    protected static string $relationship = 'lessons';

    protected static ?string $title = 'الدروس';

    protected static ?string $modelLabel = 'درس';

    protected static ?string $pluralModelLabel = 'الدروس';

    public function form(Schema $schema): Schema
    {
        return $schema->components(LessonForm::fields(withModule: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->reorderable('position')
            ->defaultSort('position')
            ->description('اسحب الصفوف لتغيير ترتيب الدروس.')
            ->columns([
                TextColumn::make('position')->label('#'),
                TextColumn::make('title')->label('الدرس'),
                IconColumn::make('is_free_preview')->label('تعريفي مجاني')->boolean()->falseIcon(Heroicon::Minus)->falseColor('gray'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
