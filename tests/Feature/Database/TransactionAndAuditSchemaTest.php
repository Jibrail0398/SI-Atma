<?php

use App\Enums\ActivityAction;
use App\Enums\Branch;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Models\ActivityLog;
use App\Models\Car;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('payment uses UUID primary key and preserves trashed student and packet relations', function () {
    $packet = Packet::factory()->create(['price' => 750000]);
    $student = Student::factory()->create(['packet_id' => $packet->id]);
    $payment = Payment::factory()->approved()->transfer()->create([
        'student_id' => $student->id,
        'packet_id' => $packet->id,
        'amount' => $packet->price,
    ]);

    expect(Str::isUuid($payment->id))->toBeTrue()
        ->and($payment->status)->toBe(PaymentStatus::Approved)
        ->and($payment->payment_method)->toBe(PaymentMethod::Transfer)
        ->and($student->payments)->toHaveCount(1)
        ->and($packet->payments)->toHaveCount(1);

    expect(fn () => $student->forceDelete())->toThrow(QueryException::class);

    $student->delete();
    $packet->delete();

    $freshPayment = $payment->fresh();
    expect($freshPayment->student)->not->toBeNull()
        ->and($freshPayment->packet)->not->toBeNull();
});

test('schedule exposes 12 non-break slots, calculates night fee, and preserves trashed relations', function () {
    expect(Schedule::TIME_SLOTS)->toHaveCount(12)
        ->and(Schedule::TIME_SLOTS)->not->toContain('12:00-13:00')
        ->and(Schedule::nightFeeForSlot('16:00-17:00'))->toBe(0)
        ->and(Schedule::nightFeeForSlot('17:00-18:00'))->toBe(5000)
        ->and(Schedule::nightFeeForSlot('19:00-20:00'))->toBe(5000);

    $instructor = User::factory()->instructor()->create();
    $car = Car::factory()->manual()->create();
    $student = Student::factory()->create();

    $schedule = Schedule::factory()->nightSlot()->complete()->create([
        'instructor_id' => $instructor->id,
        'car_id' => $car->id,
        'student_id' => $student->id,
    ]);

    expect($schedule->status)->toBe(ScheduleStatus::Complete)
        ->and($schedule->night_fee)->toBe(5000)
        ->and($instructor->schedules)->toHaveCount(1)
        ->and($car->schedules)->toHaveCount(1)
        ->and($student->schedules)->toHaveCount(1);

    $instructor->delete();
    $car->delete();
    $student->delete();

    $fresh = $schedule->fresh();
    expect($fresh->instructor)->not->toBeNull()
        ->and($fresh->car)->not->toBeNull()
        ->and($fresh->student)->not->toBeNull();
});

test('activity_logs table is append-only without updated_at or deleted_at and accepts both integer and UUID subject_id', function () {
    expect(Schema::hasColumn('activity_logs', 'updated_at'))->toBeFalse()
        ->and(Schema::hasColumn('activity_logs', 'deleted_at'))->toBeFalse()
        ->and(in_array(SoftDeletes::class, class_uses_recursive(ActivityLog::class), true))->toBeFalse();

    $payment = Payment::factory()->create();
    $user = User::factory()->admin()->create();

    $log = ActivityLog::factory()->create([
        'user_id' => $user->id,
        'action' => ActivityAction::Created,
        'subject_type' => Payment::class,
        'subject_id' => $payment->id,
        'properties' => ['new' => ['amount' => $payment->amount]],
    ]);

    $failedLoginLog = ActivityLog::factory()->create([
        'user_id' => null,
        'action' => ActivityAction::LoginFailed,
        'subject_type' => null,
        'subject_id' => null,
    ]);

    $user->delete();

    expect(fn () => $log->update(['description' => 'Tampered description']))
        ->toThrow(LogicException::class, 'Activity logs are immutable.');
    expect(fn () => $log->delete())
        ->toThrow(LogicException::class, 'Activity logs are immutable.');

    expect($log->fresh()->subject_id)->toBe($payment->id)
        ->and($log->fresh()->description)->not->toBe('Tampered description')
        ->and($log->fresh()->properties)->toBe(['new' => ['amount' => $payment->amount]])
        ->and($log->fresh()->user)->not->toBeNull()
        ->and($failedLoginLog->user)->toBeNull();
});

test('transaction and audit schemas, composite indexes, remaining factory states, and FK restrictions match specification', function () {
    expect(Schema::hasColumns('payments', [
        'id', 'student_id', 'packet_id', 'branch', 'amount',
        'payment_method', 'payment_evidence', 'status',
        'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue()
        ->and(Schema::hasColumns('schedules', [
            'id', 'branch', 'session_date', 'time_slot',
            'instructor_id', 'student_id', 'car_id', 'night_fee', 'status',
            'created_at', 'updated_at', 'deleted_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumns('activity_logs', [
            'id', 'user_id', 'action', 'subject_type', 'subject_id',
            'description', 'properties', 'ip_address', 'user_agent', 'created_at',
        ]))->toBeTrue()
        ->and(Schema::hasIndex('schedules', 'idx_schedules_date_slot_status'))->toBeTrue()
        ->and(Schema::hasIndex('schedules', 'idx_schedules_branch_date'))->toBeTrue()
        ->and(Schema::hasIndex('schedules', 'idx_schedules_instructor_date'))->toBeTrue()
        ->and(Schema::hasIndex('schedules', 'idx_schedules_car_date'))->toBeTrue()
        ->and(Schema::hasIndex('schedules', 'idx_schedules_student_status'))->toBeTrue();

    $customPacket = Packet::factory()->create(['price' => 960000]);
    $stringPacketPayment = Payment::factory()->create([
        'packet_id' => (string) $customPacket->id,
    ]);
    $defaultPayment = Payment::factory()->rejected()->cash()->create();
    expect($stringPacketPayment->amount)->toBe(960000)
        ->and($defaultPayment->status)->toBe(PaymentStatus::Rejected)
        ->and($defaultPayment->payment_method)->toBe(PaymentMethod::Cash)
        ->and($defaultPayment->payment_evidence)->toBeNull()
        ->and($defaultPayment->branch)->toBeInstanceOf(Branch::class)
        ->and($defaultPayment->amount)->toBeInt();

    $maticPacket = Packet::factory()->matic()->create();
    $maticStudent = Student::factory()->create(['packet_id' => $maticPacket->id]);
    $alignedSchedule = Schedule::factory()->create(['student_id' => $maticStudent->id]);
    $defaultSchedules = Schedule::factory()->count(8)->create();
    $daySchedule = Schedule::factory()->daySlot()->onGoing()->create();
    $cancelledSchedule = Schedule::factory()->cancelled()->create(['time_slot' => '18:00-19:00']);

    foreach ($defaultSchedules as $defaultSchedule) {
        expect($defaultSchedule->car->car_type)->toBe($defaultSchedule->student->packet->car_type);
    }

    expect($alignedSchedule->car->car_type)->toBe($maticPacket->car_type)
        ->and($daySchedule->car->car_type)->toBe($daySchedule->student->packet->car_type)
        ->and($daySchedule->status)->toBe(ScheduleStatus::OnGoing)
        ->and($daySchedule->night_fee)->toBe(0)
        ->and(Schedule::NIGHT_TIME_SLOTS)->not->toContain($daySchedule->time_slot)
        ->and($daySchedule->session_date)->toBeInstanceOf(Carbon::class)
        ->and($cancelledSchedule->status)->toBe(ScheduleStatus::Cancelled)
        ->and($cancelledSchedule->night_fee)->toBe(5000);

    $scheduleLog = ActivityLog::factory()->create([
        'user_id' => $daySchedule->instructor_id,
        'action' => ActivityAction::Updated,
        'subject_type' => Schedule::class,
        'subject_id' => (string) $daySchedule->id,
    ]);

    expect($scheduleLog->fresh()->subject_id)->toBe((string) $daySchedule->id)
        ->and($daySchedule->instructor->activityLogs)->toHaveCount(1);

    $instructor = $daySchedule->instructor;
    expect(fn () => $instructor->forceDelete())->toThrow(QueryException::class);
    $instructor->delete();
    expect($instructor->trashed())->toBeTrue();

    expect(fn () => $daySchedule->car->forceDelete())->toThrow(QueryException::class);
    expect(fn () => $defaultPayment->packet->forceDelete())->toThrow(QueryException::class);

    $auditOnlyUser = User::factory()->admin()->create();
    ActivityLog::factory()->create([
        'user_id' => $auditOnlyUser->id,
        'action' => ActivityAction::Login,
    ]);

    expect($auditOnlyUser->schedules()->count())->toBe(0);
    expect(fn () => $auditOnlyUser->forceDelete())->toThrow(QueryException::class);
});
