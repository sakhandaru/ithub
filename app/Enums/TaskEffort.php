<?php

namespace App\Enums;

enum TaskEffort: string
{
    case Xs = 'xs';
    case S = 's';
    case M = 'm';
    case L = 'l';
    case Xl = 'xl';

    public function points(): int
    {
        return match ($this) {
            self::Xs => 1,
            self::S => 2,
            self::M => 3,
            self::L => 5,
            self::Xl => 8,
        };
    }

    public function label(): string
    {
        return strtoupper($this->value);
    }
}
