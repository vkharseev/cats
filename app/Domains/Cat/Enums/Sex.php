<?php

namespace App\Domains\Cat\Enums;

use Filament\Support\Contracts\HasLabel;

enum Sex: int implements HasLabel
{
    case Male = 1;
    case Female = 2;

    public function getLabel(): string
    {
        return match ($this) {
            self::Male => 'Мальчик',
            self::Female => 'Девочка',
        };
    }
}
