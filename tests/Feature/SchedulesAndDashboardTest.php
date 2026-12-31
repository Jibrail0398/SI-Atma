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
use Carbon\Carbon;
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
        ->and($schedule->status)->toBe(ScheduleStatus::NotStarted);

    // Cross-branch global instructor conflict rejected
    $this->actingAs($admin)->post(route('admin.schedules.store'), [
        'branch' => Branch::Margasari->value,
        'session_date' => $sessionDate,
        'time_slot' => '17:00-18:00',
        'student_id' => $studentB->id,
        'instructor_id' => $instructor->id,
        'car_id' => Car::factory()->manual()->create()->id,
    ])->assertSessionHas('toast_error');

    // Confirming complete before session ends is rejected
    $this->actingAs($admin)->put(route('admin.schedules.update', $schedule), [
        'branch' => Branch::Wirasaba->value,
        'session_date' => $sessionDate,
        'time_slot' => '17:00-18:00',
        'instructor_id' => $instructor->id,
        'car_id' => $manualCar->id,
        'status' => ScheduleStatus::Complete->value,
    ])->assertSessionHas('toast_error');

    expect($schedule->fresh()->status)->toBe(ScheduleStatus::NotStarted);

    // After session time has passed, confirming complete deducts quota and marks student complete when 0
    $this->travelTo(Carbon::parse("{$sessionDate} 18:05:00", config('app.timezone')));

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

test('new schedule automatically receives Belum Mulai, Sedang Berlangsung, or Selesai based on current time', function () {
    $this->travelTo(Carbon::parse('2026-06-15 10:30:00', config('app.timezone')));

    $admin = User::factory()->admin()->create();
    $instructor = User::factory()->instructor()->create();
    $packet = Packet::factory()->manual()->create(['training_quota' => 5]);
    $car = Car::factory()->manual()->create();
    $student = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 5,
    ]);

    // Future slot (14:00-15:00) -> Belum Mulai
    $this->actingAs($admin)->post(route('admin.schedules.store'), [
        'branch' => Branch::Wirasaba->value,
        'session_date' => '2026-06-15',
        'time_slot' => '14:00-15:00',
        'student_id' => $student->id,
        'instructor_id' => $instructor->id,
        'car_id' => $car->id,
    ])->assertRedirect();

    // Current slot (10:00-11:00) -> Sedang Berlangsung
    $this->actingAs($admin)->post(route('admin.schedules.store'), [
        'branch' => Branch::Wirasaba->value,
        'session_date' => '2026-06-15',
        'time_slot' => '10:00-11:00',
        'student_id' => $student->id,
        'instructor_id' => $instructor->id,
        'car_id' => $car->id,
    ])->assertRedirect();

    // Past slot (08:00-09:00) -> Selesai (deducts quota -1)
    $this->actingAs($admin)->post(route('admin.schedules.store'), [
        'branch' => Branch::Wirasaba->value,
        'session_date' => '2026-06-15',
        'time_slot' => '08:00-09:00',
        'student_id' => $student->id,
        'instructor_id' => $instructor->id,
        'car_id' => $car->id,
    ])->assertRedirect();

    $bySlot = Schedule::all()->keyBy('time_slot');

    expect($bySlot['14:00-15:00']->status)->toBe(ScheduleStatus::NotStarted)
        ->and($bySlot['10:00-11:00']->status)->toBe(ScheduleStatus::OnGoing)
        ->and($bySlot['08:00-09:00']->status)->toBe(ScheduleStatus::Complete)
        ->and($student->fresh()->remaining_quota)->toBe(4);
});

test('editing schedule blocks Selesai before session end but allows cancelling Belum Mulai, Sedang Berlangsung, and Selesai', function () {
    $this->travelTo(Carbon::parse('2026-06-15 10:30:00', config('app.timezone')));

    $admin = User::factory()->admin()->create();
    $instructor = User::factory()->instructor()->create();
    $packet = Packet::factory()->manual()->create(['training_quota' => 5]);
    $car = Car::factory()->manual()->create();
    $student = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 4,
    ]);

    $notStarted = Schedule::factory()->notStarted()->create([
        'branch' => Branch::Wirasaba,
        'session_date' => '2026-06-15',
        'time_slot' => '14:00-15:00',
        'instructor_id' => $instructor->id,
        'student_id' => $student->id,
        'car_id' => $car->id,
    ]);

    $onGoing = Schedule::factory()->onGoing()->create([
        'branch' => Branch::Wirasaba,
        'session_date' => '2026-06-15',
        'time_slot' => '10:00-11:00',
        'instructor_id' => $instructor->id,
        'student_id' => $student->id,
        'car_id' => $car->id,
    ]);

    $complete = Schedule::factory()->complete()->create([
        'branch' => Branch::Wirasaba,
        'session_date' => '2026-06-15',
        'time_slot' => '08:00-09:00',
        'instructor_id' => $instructor->id,
        'student_id' => $student->id,
        'car_id' => $car->id,
    ]);

    // Ongoing session cannot be changed to Complete while still in progress
    $this->actingAs($admin)->put(route('admin.schedules.update', $onGoing), [
        'branch' => Branch::Wirasaba->value,
        'session_date' => '2026-06-15',
        'time_slot' => '10:00-11:00',
        'instructor_id' => $instructor->id,
        'car_id' => $car->id,
        'status' => ScheduleStatus::Complete->value,
    ])->assertSessionHas('toast_error');

    expect($onGoing->fresh()->status)->toBe(ScheduleStatus::OnGoing);

    // All three (Belum Mulai, Sedang Berlangsung, Selesai) can be changed to Dibatalkan
    foreach ([$notStarted, $onGoing, $complete] as $schedule) {
        $this->actingAs($admin)->put(route('admin.schedules.update', $schedule), [
            'branch' => Branch::Wirasaba->value,
            'session_date' => $schedule->session_date->toDateString(),
            'time_slot' => $schedule->time_slot,
            'instructor_id' => $instructor->id,
            'car_id' => $car->id,
            'status' => ScheduleStatus::Cancelled->value,
        ])->assertRedirect();
    }

    expect($notStarted->fresh()->status)->toBe(ScheduleStatus::Cancelled)
        ->and($onGoing->fresh()->status)->toBe(ScheduleStatus::Cancelled)
        ->and($complete->fresh()->status)->toBe(ScheduleStatus::Cancelled)
        ->and($student->fresh()->remaining_quota)->toBe(5);
});

test('schedule statuses automatically transition to Sedang Berlangsung and Selesai when time advances while Cancelled stays unchanged', function () {
    $this->travelTo(Carbon::parse('2026-06-15 09:00:00', config('app.timezone')));

    $admin = User::factory()->admin()->create();
    $instructor = User::factory()->instructor()->create();
    $packet = Packet::factory()->manual()->create(['training_quota' => 1]);
    $car = Car::factory()->manual()->create();
    $student = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 1,
    ]);

    $activeSchedule = Schedule::factory()->notStarted()->create([
        'branch' => Branch::Wirasaba,
        'session_date' => '2026-06-15',
        'time_slot' => '10:00-11:00',
        'instructor_id' => $instructor->id,
        'student_id' => $student->id,
        'car_id' => $car->id,
    ]);

    $cancelledSchedule = Schedule::factory()->cancelled()->create([
        'branch' => Branch::Wirasaba,
        'session_date' => '2026-06-15',
        'time_slot' => '08:00-09:00',
        'instructor_id' => $instructor->id,
        'student_id' => $student->id,
        'car_id' => $car->id,
    ]);

    // Time enters 10:00-11:00 -> automatically transitions to Sedang Berlangsung
    $this->travelTo(Carbon::parse('2026-06-15 10:15:00', config('app.timezone')));

    $this->actingAs($admin)
        ->get(route('admin.schedules.index', ['branch' => Branch::Wirasaba->value, 'date' => '2026-06-15']))
        ->assertOk();

    expect($activeSchedule->fresh()->status)->toBe(ScheduleStatus::OnGoing)
        ->and($cancelledSchedule->fresh()->status)->toBe(ScheduleStatus::Cancelled)
        ->and($student->fresh()->remaining_quota)->toBe(1);

    // Time passes 11:00 -> automatically transitions to Selesai and deducts quota
    $this->travelTo(Carbon::parse('2026-06-15 11:00:00', config('app.timezone')));

    $this->artisan('schedules:sync-statuses')->assertSuccessful();

    expect($activeSchedule->fresh()->status)->toBe(ScheduleStatus::Complete)
        ->and($cancelledSchedule->fresh()->status)->toBe(ScheduleStatus::Cancelled)
        ->and($student->fresh()->remaining_quota)->toBe(0)
        ->and($student->fresh()->status)->toBe(StudentStatus::Complete);
});
