<?php

namespace Database\Seeders;

use App\Enums\Branch;
use App\Enums\UserBranch;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed core accounts and active instructors across branches.
     */
    public function run(): void
    {
        $hashedPassword = Hash::make(config('app.default_password'));

        /**
         * @var list<array{
         *     name: string,
         *     username: string,
         *     phone: string,
         *     branch: UserBranch,
         *     available_branches: list<string>|null,
         *     address: string,
         *     role: UserRole
         * }> $users
         */
        $users = [
            [
                'name' => 'Superadmin Atma Stir',
                'username' => 'superadmin',
                'phone' => '081210000001',
                'branch' => UserBranch::All,
                'available_branches' => null,
                'address' => 'Jl. Tuparev No. 10, Karawang Barat, Karawang',
                'role' => UserRole::Superadmin,
            ],
            [
                'name' => 'Admin Operasional Atma',
                'username' => 'admin',
                'phone' => '081210000002',
                'branch' => UserBranch::All,
                'available_branches' => null,
                'address' => 'Jl. Ahmad Yani No. 24, Karawang Barat, Karawang',
                'role' => UserRole::Admin,
            ],
            [
                'name' => 'Budi Santoso',
                'username' => 'instructor',
                'phone' => '081210000003',
                'branch' => UserBranch::All,
                'available_branches' => Branch::values(),
                'address' => 'Jl. Surotokunto No. 45, Adiarsa Timur, Karawang',
                'role' => UserRole::Instructor,
            ],
            [
                'name' => 'Hendra Wijaya',
                'username' => 'instruktur_hendra',
                'phone' => '081210000004',
                'branch' => UserBranch::Wirasaba,
                'available_branches' => [Branch::Wirasaba->value, Branch::Margasari->value],
                'address' => 'Jl. Surotokunto Km. 3, Wirasaba, Karawang Timur',
                'role' => UserRole::Instructor,
            ],
            [
                'name' => 'Dedi Kurniawan',
                'username' => 'instruktur_dedi',
                'phone' => '081210000005',
                'branch' => UserBranch::Wirasaba,
                'available_branches' => [Branch::Wirasaba->value],
                'address' => 'Perum Johar Permai Blok B2, Karawang Timur',
                'role' => UserRole::Instructor,
            ],
            [
                'name' => 'Agus Setiawan',
                'username' => 'instruktur_agus',
                'phone' => '081210000006',
                'branch' => UserBranch::Margasari,
                'available_branches' => [Branch::Margasari->value, Branch::GaluhMas->value],
                'address' => 'Jl. Raya Kosambi-Klari No. 18, Margasari, Karawang Timur',
                'role' => UserRole::Instructor,
            ],
            [
                'name' => 'Rizky Pratama',
                'username' => 'instruktur_rizky',
                'phone' => '081210000007',
                'branch' => UserBranch::Margasari,
                'available_branches' => [Branch::Margasari->value],
                'address' => 'Perum Citra Kebun Mas Blok D4, Margasari, Karawang',
                'role' => UserRole::Instructor,
            ],
            [
                'name' => 'Taufik Hidayat',
                'username' => 'instruktur_taufik',
                'phone' => '081210000008',
                'branch' => UserBranch::GaluhMas,
                'available_branches' => [Branch::Wirasaba->value, Branch::GaluhMas->value],
                'address' => 'Perum Galuh Mas Cluster Sukaharja, Telukjambe Timur, Karawang',
                'role' => UserRole::Instructor,
            ],
        ];

        foreach ($users as $userData) {
            User::create([
                ...$userData,
                'password' => $hashedPassword,
                'photo' => null,
            ]);
        }
    }
}
