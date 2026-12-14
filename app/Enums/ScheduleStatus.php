<?php

namespace App\Enums;

enum ScheduleStatus: string
{
    case OnGoing = 'on_going';
    case Complete = 'complete';
    case Cancelled = 'cancelled';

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
            self::OnGoing => 'Berlangsung',
            self::Complete => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
