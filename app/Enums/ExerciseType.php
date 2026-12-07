<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ExerciseType: string implements HasLabel
{
    case Text = 'text';
    case File = 'file';

    public function getLabel(): string
    {
        return match ($this) {
            self::Text => 'نص',
            self::File => 'ملف',
        };
    }
}
