<?php

namespace App\Filament\Resources\Modules\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات الوحدة')
                ->columns(2)
                ->columnSpanFull()
                ->schema(self::fields()),
        ]);
    }

    /**
     * @return array<int, Component>
     */
    public static function fields(bool $withLevel = true): array
    {
        return array_values(array_filter([
            $withLevel
                ? Select::make('level_id')
                    ->label('المستوى')
                    ->relationship('level', 'title', fn ($query) => $query->orderBy('course_id')->orderBy('position'))
                    ->required()
                    ->preload()
                    ->native(false)
                : null,
            TextInput::make('title')
                ->label('العنوان')
                ->required()
                ->maxLength(255),
            TextInput::make('live_session_url')
                ->label('رابط الجلسة المباشرة')
                ->helperText('اختياري: رابط Zoom أو Teams أو Meet للجلسة المباشرة لهذه الوحدة.')
                ->url()
                ->maxLength(2048)
                ->columnSpanFull(),
        ]));
    }
}
