<?php

use App\Enums\Branch;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Models\Car;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('admin schedule enforces global anti-double-booking, transmission match, night fee, and quota transitions', function () {
    $admin = User::factory()->admin()->create();
    $instructor = User::factory()->instructor()->create();
    $manualPacket = Packet::factory()->manual()->create(['training_quota' => 2, 'price' => 500000]);
    $manualCar = Car::factory()->manual()->create();
    $maticCar = Car::factory()->matic()->create();

    $studentA = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $manualPacket->id,
        'remaining_quota' => 1,
    ]);
    $studentB = Student::factory()->active()->forBranch(Branch::Margasari)->create([
        'packet_id' => $manualPacket->id,
        'remaining_quota' => 2,
    ]);

    $sessionDate = now()->addDays(2)->toDateString();

    // Transmission mismatch rejected
    $this->actingAs($admin)->post(route('admin.schedules.store'), [
        'branch' => Branch::Wirasaba->value,
        'session_date' => $sessionDate,
        'time_slot' => '17:00-18:00',
        'student_id' => $studentA->id,
        'instructor_id' => $instructor->id,
        'car_id' => $maticCar->id,
    ])->assertSessionHas('toast_error');

    // Valid night slot booking succeeds with night_fee = 5000
    $this->actingAs($admin)->post(route('admin.schedules.store'), [
        'branch' => Branch::Wirasaba->value,
        'session_date' => $sessionDate,
        'time_slot' => '17:00-18:00',
        'student_id' => $studentA->id,
        'instructor_id' => $instructor->id,
        'car_id' => $manualCar->id,
    ])->assertRedirect();

    $schedule = Schedule::firstOrFail();
    expect($schedule->night_fee)->toBe(5000)
        ->and($schedule->status)->toBe(ScheduleStatus::OnGoing);

    // Cross-branch global instructor conflict rejected
    $this->actingAs($admin)->post(route('admin.schedules.store'), [
        'branch' => Branch::Margasari->value,
        'session_date' => $sessionDate,
        'time_slot' => '17:00-18:00',
        'student_id' => $studentB->id,
        'instructor_id' => $instructor->id,
        'car_id' => Car::factory()->manual()->create()->id,
    ])->assertSessionHas('toast_error');

    // Confirming complete deducts quota and marks student complete when 0
    $this->actingAs($admin)->put(route('admin.schedules.update', $schedule), [
        'branch' => Branch::Wirasaba->value,
        'session_date' => $sessionDate,
        'time_slot' => '17:00-18:00',
        'instructor_id' => $instructor->id,
        'car_id' => $manualCar->id,
        'status' => ScheduleStatus::Complete->value,
    ])->assertRedirect();

    expect($studentA->fresh()->remaining_quota)->toBe(0)
        ->and($studentA->fresh()->status)->toBe(StudentStatus::Complete);
});

test('calendar displays Jadwal Habis badge when all 12 slots are full and instructor view is strictly read-only', function () {
    $admin = User::factory()->admin()->create();
    $instructor = User::factory()->instructor()->create();
    $car = Car::factory()->manual()->create();
    $packet = Packet::factory()->manual()->create(['training_quota' => 15]);
    $student = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 15,
    ]);

    $date = now()->startOfDay();
    foreach (Schedule::TIME_SLOTS as $slot) {
        Schedule::factory()->onGoing()->create([
            'branch' => Branch::Wirasaba,
            'session_date' => $date->toDateString(),
            'time_slot' => $slot,
            'instructor_id' => $instructor->id,
            'student_id' => $student->id,
            'car_id' => $car->id,
            'night_fee' => Schedule::nightFeeForSlot($slot),
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.schedules.index', ['branch' => Branch::Wirasaba->value, 'date' => $date->toDateString()]))
        ->assertOk()
        ->assertSee('Jam Istirahat')
        ->assertSee('+Rp 5.000')
        ->assertSee('Jadwal Habis');

    $this->actingAs($instructor)
        ->get(route('instructor.schedules.index', ['date' => $date->toDateString()]))
        ->assertOk()
        ->assertSee('Mode Lihat Saja')
        ->assertSee($student->name)
        ->assertDontSee('+ Tambah Jadwal');
});

test('dashboard computes package plus night fee revenue and exports valid xlsx workbook', function () {
    $admin = User::factory()->admin()->create();
    $instructor = User::factory()->instructor()->create();
    $packet = Packet::factory()->manual()->create(['price' => 800000, 'training_quota' => 10]);
    $car = Car::factory()->manual()->create();
    $student = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 9,
    ]);

    Payment::factory()->approved()->create([
        'student_id' => $student->id,
        'packet_id' => $packet->id,
        'branch' => Branch::Wirasaba,
        'amount' => 800000,
        'payment_method' => PaymentMethod::Cash,
        'status' => PaymentStatus::Approved,
    ]);

    Schedule::factory()->complete()->create([
        'branch' => Branch::Wirasaba,
        'session_date' => now()->toDateString(),
        'time_slot' => '18:00-19:00',
        'instructor_id' => $instructor->id,
        'student_id' => $student->id,
        'car_id' => $car->id,
        'night_fee' => 5000,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard', ['period' => 'daily', 'date' => now()->toDateString(), 'branch' => Branch::Wirasaba->value]))
        ->assertOk()
        ->assertSee('Rp 805.000')
        ->assertSee('Ekspor Excel (.xlsx)');

    $exportResponse = $this->actingAs($admin)
        ->get(route('admin.dashboard.export', ['period' => 'daily', 'date' => now()->toDateString()]));

    $exportResponse->assertOk();
    expect($exportResponse->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
});
