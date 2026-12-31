<?php

use App\Enums\ActivityAction;
use App\Enums\Branch;
use App\Enums\CarType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Enums\UserBranch;
use App\Enums\UserRole;

test('all domain enums expose exact database backing values and Indonesian labels', function () {
    expect(UserRole::values())->toBe(['superadmin', 'admin', 'instructor'])
        ->and(UserRole::Superadmin->label())->toBe('Superadmin')
        ->and(UserRole::Admin->label())->toBe('Admin')
        ->and(UserRole::Instructor->label())->toBe('Instruktur')
        ->and(Branch::values())->toBe(['Wirasaba', 'Margasari', 'GaluhMas'])
        ->and(Branch::Wirasaba->label())->toBe('Wirasaba')
        ->and(Branch::Margasari->label())->toBe('Margasari')
        ->and(Branch::GaluhMas->label())->toBe('Galuh Mas')
        ->and(UserBranch::values())->toBe(['Wirasaba', 'Margasari', 'GaluhMas', 'Semua'])
        ->and(UserBranch::Wirasaba->label())->toBe('Wirasaba')
        ->and(UserBranch::Margasari->label())->toBe('Margasari')
        ->and(UserBranch::GaluhMas->label())->toBe('Galuh Mas')
        ->and(UserBranch::All->label())->toBe('Semua Cabang')
        ->and(CarType::values())->toBe(['matic', 'manual'])
        ->and(CarType::Matic->label())->toBe('Matic')
        ->and(CarType::Manual->label())->toBe('Manual')
        ->and(StudentStatus::values())->toBe(['active', 'complete', 'expired'])
        ->and(StudentStatus::Active->label())->toBe('Aktif')
        ->and(StudentStatus::Complete->label())->toBe('Selesai')
        ->and(StudentStatus::Expired->label())->toBe('Kedaluwarsa')
        ->and(PaymentMethod::values())->toBe(['transfer', 'cash'])
        ->and(PaymentMethod::Transfer->label())->toBe('Transfer')
        ->and(PaymentMethod::Cash->label())->toBe('Tunai')
        ->and(PaymentStatus::values())->toBe(['approved', 'rejected'])
        ->and(PaymentStatus::Approved->label())->toBe('Disetujui')
        ->and(PaymentStatus::Rejected->label())->toBe('Ditolak')
        ->and(ScheduleStatus::values())->toBe(['not_started', 'on_going', 'complete', 'cancelled'])
        ->and(ScheduleStatus::NotStarted->label())->toBe('Belum Mulai')
        ->and(ScheduleStatus::OnGoing->label())->toBe('Sedang Berlangsung')
        ->and(ScheduleStatus::Complete->label())->toBe('Selesai')
        ->and(ScheduleStatus::Cancelled->label())->toBe('Dibatalkan')
        ->and(ActivityAction::values())->toBe(['login', 'logout', 'login_failed', 'created', 'updated', 'deleted'])
        ->and(ActivityAction::Login->label())->toBe('Login')
        ->and(ActivityAction::Logout->label())->toBe('Logout')
        ->and(ActivityAction::LoginFailed->label())->toBe('Gagal Login')
        ->and(ActivityAction::Created->label())->toBe('Tambah Data')
        ->and(ActivityAction::Updated->label())->toBe('Ubah Data')
        ->and(ActivityAction::Deleted->label())->toBe('Hapus Data');
});
