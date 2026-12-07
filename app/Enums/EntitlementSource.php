<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum EntitlementSource: string implements HasLabel
{
    case Purchase = 'purchase';
    case Manual = 'manual';

    public function getLabel(): string
    {
        return match ($this) {
            self::Purchase => 'شراء',
            self::Manual => 'منح يدوي',
        };
    }
}
