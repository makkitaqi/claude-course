<?php

namespace App\Filament\Resources\Levels\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LevelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات المستوى')
                ->columns(2)
                ->columnSpanFull()
                ->schema(self::fields()),
        ]);
    }

    /**
     * @return array<int, Component>
     */
    public static function fields(bool $withCourse = true): array
    {
        return array_values(array_filter([
            $withCourse
                ? Select::make('course_id')
                    ->label('الدورة')
                    ->relationship('course', 'title')
                    ->required()
                    ->preload()
                    ->native(false)
                : null,
            TextInput::make('title')
                ->label('العنوان')
                ->required()
                ->maxLength(255),
            Textarea::make('description')
                ->label('الوصف ومعيار الإتمام')
                ->rows(3)
                ->columnSpanFull(),
            TextInput::make('price')
                ->label('السعر')
                ->numeric()
                ->minValue(0)
                ->step('0.01')
                ->suffix('ر.س')
                ->required()
                ->default(0),
            TextInput::make('unlock_threshold')
                ->label('نسبة الإكمال لفتح المستوى التالي')
                ->helperText('نسبة الدروس المكتملة مع التمرين في هذا المستوى.')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(100)
                ->suffix('٪')
                ->required()
                ->default(fn (): int => (int) config('platform.unlock_threshold')),
        ]));
    }
}
