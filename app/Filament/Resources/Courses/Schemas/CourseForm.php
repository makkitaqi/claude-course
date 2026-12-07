<?php

namespace App\Filament\Resources\Courses\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الدورة')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label('العنوان')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('المعرّف في الرابط')
                            ->helperText('بالإنجليزية وبدون مسافات، مثل: claude-basics')
                            ->required()
                            ->maxLength(255)
                            ->alphaDash()
                            ->unique(ignoreRecord: true),
                        Textarea::make('description')
                            ->label('الوصف')
                            ->rows(4)
                            ->columnSpanFull(),
                        FileUpload::make('cover')
                            ->label('صورة الغلاف')
                            ->image()
                            ->disk('public')
                            ->directory('courses')
                            ->maxSize(2048),
                        Toggle::make('is_published')
                            ->label('منشورة للزوار')
                            ->helperText('عند الإيقاف لا تظهر الدورة في الصفحة الرئيسية.'),
                    ]),
            ]);
    }
}
