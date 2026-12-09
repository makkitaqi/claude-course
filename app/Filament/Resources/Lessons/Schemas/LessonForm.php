<?php

namespace App\Filament\Resources\Lessons\Schemas;

use App\Filament\Forms\Components\VideoUpload;
use App\Models\Module;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LessonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات الدرس')
                ->columns(2)
                ->columnSpanFull()
                ->schema(self::fields()),
        ]);
    }

    /**
     * @return array<int, Component>
     */
    public static function fields(bool $withModule = true): array
    {
        return array_values(array_filter([
            $withModule
                ? Select::make('module_id')
                    ->label('الوحدة')
                    ->relationship('module', 'title', fn ($query) => $query->with('level'))
                    ->getOptionLabelFromRecordUsing(fn (Module $record): string => "{$record->level?->title} ← {$record->title}")
                    ->required()
                    ->preload()
                    ->searchable()
                    ->native(false)
                : null,
            TextInput::make('title')
                ->label('العنوان')
                ->required()
                ->maxLength(255),
            VideoUpload::make('video_id')
                ->label('الفيديو')
                ->columnSpanFull(),
            Textarea::make('summary')
                ->label('ملخص الدرس وملاحظاته')
                ->rows(4)
                ->columnSpanFull(),
            Toggle::make('is_free_preview')
                ->label('درس تعريفي مجاني')
                ->helperText('يشاهده الزوار بدون اشتراك.')
                ->columnSpanFull(),
            Repeater::make('resources')
                ->label('المرفقات والروابط')
                ->schema([
                    TextInput::make('title')->label('الاسم')->required()->maxLength(255),
                    TextInput::make('url')->label('الرابط')->url()->required()->maxLength(2048),
                ])
                ->columns(2)
                ->defaultItems(0)
                ->addActionLabel('أضف مرفقاً')
                ->reorderable()
                ->collapsible()
                ->columnSpanFull(),
        ]));
    }
}
