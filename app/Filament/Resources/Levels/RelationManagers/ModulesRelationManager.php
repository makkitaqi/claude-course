<?php

namespace App\Filament\Resources\Levels\RelationManagers;

use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\Modules\Schemas\ModuleForm;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ModulesRelationManager extends RelationManager
{
    protected static string $relationship = 'modules';

    protected static ?string $title = 'الوحدات';

    protected static ?string $modelLabel = 'وحدة';

    protected static ?string $pluralModelLabel = 'الوحدات';

    public function form(Schema $schema): Schema
    {
        return $schema->components(ModuleForm::fields(withLevel: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->reorderable('position')
            ->defaultSort('position')
            ->description('اسحب الصفوف لتغيير ترتيب الوحدات.')
            ->columns([
                TextColumn::make('position')->label('#'),
                TextColumn::make('title')->label('الوحدة'),
                TextColumn::make('lessons_count')->label('الدروس')->counts('lessons'),
                IconColumn::make('live_session_url')
                    ->label('جلسة مباشرة')
                    ->boolean()
                    ->falseIcon(Heroicon::Minus)
                    ->falseColor('gray')
                    ->getStateUsing(fn (Model $record): bool => filled($record->live_session_url)),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('فتح')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (Model $record): string => ModuleResource::getUrl('edit', ['record' => $record])),
                DeleteAction::make(),
            ]);
    }
}
