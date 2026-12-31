<?php

namespace App\Enums;

enum ScheduleStatus: string
{
    case NotStarted = 'not_started';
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

    /**
     * Statuses that reserve student quota and are not yet completed or cancelled.
     *
     * @return list<self>
     */
    public static function activeStatuses(): array
    {
        return [
            self::NotStarted,
            self::OnGoing,
        ];
    }

    /**
     * Statuses that occupy a calendar slot (all non-cancelled statuses).
     *
     * @return list<self>
     */
    public static function occupyingStatuses(): array
    {
        return [
            self::NotStarted,
            self::OnGoing,
            self::Complete,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Belum Mulai',
            self::OnGoing => 'Sedang Berlangsung',
            self::Complete => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
