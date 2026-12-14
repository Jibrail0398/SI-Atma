<?php

namespace App\Enums;

enum CarType: string
{
    case Matic = 'matic';
    case Manual = 'manual';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Matic => 'Matic',
            self::Manual => 'Manual',
        };
    }
}
