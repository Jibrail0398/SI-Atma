<?php

namespace App\Enums;

enum UserBranch: string
{
    case Wirasaba = 'Wirasaba';
    case Margasari = 'Margasari';
    case GaluhMas = 'GaluhMas';
    case All = 'Semua';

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
            self::Wirasaba => 'Wirasaba',
            self::Margasari => 'Margasari',
            self::GaluhMas => 'Galuh Mas',
            self::All => 'Semua Cabang',
        };
    }
}
