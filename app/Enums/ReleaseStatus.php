<?php

namespace App\Enums;

enum ReleaseStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Deploy = 'deploy';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'Direncanakan',
            self::Active => 'Aktif',
            self::Deploy => 'Deploy',
            self::Canceled => 'Dibatalkan',
        };
    }
}
