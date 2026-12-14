<?php

namespace App\Enums;

enum ActivityAction: string
{
    case Login = 'login';
    case Logout = 'logout';
    case LoginFailed = 'login_failed';
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';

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
            self::Login => 'Login',
            self::Logout => 'Logout',
            self::LoginFailed => 'Gagal Login',
            self::Created => 'Tambah Data',
            self::Updated => 'Ubah Data',
            self::Deleted => 'Hapus Data',
        };
    }
}
