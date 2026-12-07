<?php

namespace App\Filament\Resources\Modules\RelationManagers;

use App\Enums\ExerciseType;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExercisesRelationManager extends RelationManager
{
    protected static string $relationship = 'exercises';

    protected static ?string $title = 'التمارين';

    protected static ?string $modelLabel = 'تمرين';

    protected static ?string $pluralModelLabel = 'التمارين';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('العنوان')
                ->required()
                ->maxLength(255),
            Select::make('type')
                ->label('طريقة التسليم')
                ->options(ExerciseType::class)
                ->default(ExerciseType::Text)
                ->required()
                ->native(false),
            Textarea::make('instructions')
                ->label('التعليمات')
                ->rows(5)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')->label('التمرين'),
                TextColumn::make('type')->label('طريقة التسليم')->badge(),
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
