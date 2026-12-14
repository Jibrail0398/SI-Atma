<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case Complete = 'complete';
    case Expired = 'expired';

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
            self::Active => 'Aktif',
            self::Complete => 'Selesai',
            self::Expired => 'Kedaluwarsa',
        };
    }
}
