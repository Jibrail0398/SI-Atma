<?php

use App\Enums\Branch;
use App\Enums\CarType;
use App\Enums\StudentStatus;
use App\Models\Car;
use App\Models\Packet;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('packet, car, and student models cast attributes and normalize car license plate', function () {
    $packet = Packet::factory()->matic()->create([
        'training_quota' => 10,
        'price' => 850000,
    ]);

    $car = Car::factory()->matic()->create([
        'license_plate' => '  t 1234 ab ',
    ]);

    $student = Student::factory()->active()->forBranch(Branch::Margasari)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 10,
    ]);

    expect($packet->car_type)->toBe(CarType::Matic)
        ->and($packet->training_quota)->toBe(10)
        ->and($packet->price)->toBe(850000)
        ->and($car->license_plate)->toBe('T 1234 AB')
        ->and($car->car_type)->toBe(CarType::Matic)
        ->and($student->branch)->toBe(Branch::Margasari)
        ->and($student->remaining_quota)->toBe(10)
        ->and($student->status)->toBe(StudentStatus::Active)
        ->and($packet->students)->toHaveCount(1);
});

test('student retains access to soft-deleted packet via withTrashed while hard-deleting referenced packet is restricted', function () {
    $packet = Packet::factory()->manual()->create();
    $student = Student::factory()->create(['packet_id' => $packet->id]);

    expect(fn () => $packet->forceDelete())->toThrow(QueryException::class);

    $packet->delete();

    expect($packet->trashed())->toBeTrue()
        ->and($student->fresh()->packet)->not->toBeNull()
        ->and($student->fresh()->packet->id)->toBe($packet->id);
});

test('cars enforce unique license plate and cars plus students support soft deletes', function () {
    $car = Car::factory()->create(['license_plate' => 'T 9999 ZZ']);
    $student = Student::factory()->create();

    expect(fn () => Car::factory()->create(['license_plate' => 't 9999 zz']))
        ->toThrow(QueryException::class);

    $car->delete();
    $student->delete();

    expect(Car::count())->toBe(0)
        ->and(Car::withTrashed()->count())->toBe(1)
        ->and(Student::count())->toBe(0)
        ->and(Student::withTrashed()->count())->toBe(1);
});

test('packets, cars, and students schemas match specification and factory states cover manual, complete, and expired', function () {
    expect(Schema::hasColumns('packets', [
        'id', 'name', 'training_quota', 'price', 'car_type',
        'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('cars', [
            'id', 'brand', 'license_plate', 'car_type', 'photo',
            'created_at', 'updated_at', 'deleted_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('students', [
            'id', 'name', 'phone', 'address', 'branch', 'packet_id',
            'remaining_quota', 'status', 'created_at', 'updated_at', 'deleted_at',
        ]))->toBeTrue();

    $manualCar = Car::factory()->manual()->create();
    $fiveQuotaPacket = Packet::factory()->create(['training_quota' => 5]);
    $defaultActiveStudents = Student::factory()->count(15)->create([
        'packet_id' => $fiveQuotaPacket->id,
    ]);
    $completedStudent = Student::factory()->complete()->create();
    $expiredStudent = Student::factory()->expired()->create();

    foreach ($defaultActiveStudents as $activeStudent) {
        expect($activeStudent->remaining_quota)->toBeBetween(1, 5);
    }

    expect($manualCar->car_type)->toBe(CarType::Manual)
        ->and($completedStudent->status)->toBe(StudentStatus::Complete)
        ->and($completedStudent->remaining_quota)->toBe(0)
        ->and($expiredStudent->status)->toBe(StudentStatus::Expired)
        ->and($manualCar->forceDelete())->toBeTrue()
        ->and(Car::withTrashed()->find($manualCar->id))->toBeNull();
});
