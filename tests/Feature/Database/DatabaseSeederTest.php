<?php

use App\Enums\Branch;
use App\Enums\CarType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Enums\UserBranch;
use App\Enums\UserRole;
use App\Models\Car;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('database seeder populates exact required volumes and 3 core Semua-branch users', function () {
    $this->seed(DatabaseSeeder::class);

    foreach ([UserRole::Superadmin, UserRole::Admin, UserRole::Instructor] as $role) {
        expect(
            User::where('role', $role)->where('branch', UserBranch::All)->exists()
        )->toBeTrue();
    }

    expect(Packet::count())->toBeGreaterThanOrEqual(4)
        ->and(Car::count())->toBeGreaterThanOrEqual(4)
        ->and(Student::count())->toBe(10)
        ->and(Payment::count())->toBe(100)
        ->and(Schedule::count())->toBe(100);
});

test('seeded payments and schedules obey transmission, break-hour, night-fee, quota, and global anti-double-booking rules', function () {
    $this->seed(DatabaseSeeder::class);

    $payments = Payment::with(['packet', 'student'])->get();
    foreach ($payments as $payment) {
        expect($payment->amount)->toBe($payment->packet->price);

        if ($payment->payment_method === PaymentMethod::Transfer) {
            expect($payment->payment_evidence)->not->toBeNull();
        }
    }

    $schedules = Schedule::with(['student.packet', 'car', 'instructor'])->get();
    $usedInstructorSlots = [];
    $usedCarSlots = [];
    $usedStudentSlots = [];

    foreach ($schedules as $schedule) {
        expect(Schedule::TIME_SLOTS)->toContain($schedule->time_slot)
            ->and($schedule->time_slot)->not->toBe('12:00-13:00')
            ->and($schedule->night_fee)->toBe(Schedule::nightFeeForSlot($schedule->time_slot))
            ->and($schedule->instructor->role)->toBe(UserRole::Instructor)
            ->and($schedule->car->car_type)->toBe($schedule->student->packet->car_type);

        if ($schedule->status !== ScheduleStatus::Cancelled) {
            $slotKey = $schedule->session_date->toDateString().'|'.$schedule->time_slot;

            $instructorKey = $slotKey.'|'.$schedule->instructor_id;
            $carKey = $slotKey.'|'.$schedule->car_id;
            $studentKey = $slotKey.'|'.$schedule->student_id;

            expect($usedInstructorSlots)->not->toHaveKey($instructorKey)
                ->and($usedCarSlots)->not->toHaveKey($carKey)
                ->and($usedStudentSlots)->not->toHaveKey($studentKey);

            $usedInstructorSlots[$instructorKey] = true;
            $usedCarSlots[$carKey] = true;
            $usedStudentSlots[$studentKey] = true;
        }
    }

    $students = Student::with(['packet', 'schedules'])->get();
    foreach ($students as $student) {
        $onGoingCount = $student->schedules->where('status', ScheduleStatus::OnGoing)->count();

        if ($student->status === StudentStatus::Active) {
            expect($student->remaining_quota)->toBeGreaterThan(0)
                ->and($student->remaining_quota)->toBeGreaterThanOrEqual($onGoingCount);
        }

        if ($student->status === StudentStatus::Complete) {
            expect($student->remaining_quota)->toBe(0)
                ->and($onGoingCount)->toBe(0);
        }

        if ($student->status === StudentStatus::Expired) {
            expect($onGoingCount)->toBe(0);
        }
    }
});

test('seeded master catalog, instructors, branch coverage, night slots, and 12-month payment history match specification', function () {
    $this->seed(DatabaseSeeder::class);

    $coreAccounts = [
        'superadmin' => UserRole::Superadmin,
        'admin' => UserRole::Admin,
        'instructor' => UserRole::Instructor,
    ];

    foreach ($coreAccounts as $username => $expectedRole) {
        $user = User::where('username', $username)->first();
        expect($user)->not->toBeNull()
            ->and($user->role)->toBe($expectedRole)
            ->and($user->branch)->toBe(UserBranch::All)
            ->and(Hash::check('password', $user->password))->toBeTrue();
    }

    expect(User::where('role', UserRole::Instructor)->count())->toBe(6);

    foreach ([UserBranch::Wirasaba, UserBranch::Margasari, UserBranch::GaluhMas] as $userBranch) {
        expect(
            User::where('role', UserRole::Instructor)->where('branch', $userBranch)->exists()
        )->toBeTrue();
    }

    expect(Packet::count())->toBe(6)
        ->and(Packet::where('car_type', CarType::Manual)->orderBy('training_quota')->pluck('training_quota')->all())->toBe([5, 10, 12])
        ->and(Packet::where('car_type', CarType::Matic)->orderBy('training_quota')->pluck('training_quota')->all())->toBe([5, 10, 12]);

    expect(Car::count())->toBe(6)
        ->and(Car::where('car_type', CarType::Manual)->orderBy('license_plate')->pluck('license_plate')->all())->toBe(['T 1001 AS', 'T 1002 AS', 'T 1003 AS'])
        ->and(Car::where('car_type', CarType::Matic)->orderBy('license_plate')->pluck('license_plate')->all())->toBe(['T 2001 AS', 'T 2002 AS', 'T 2003 AS']);

    expect(Student::where('status', StudentStatus::Active)->count())->toBe(6)
        ->and(Student::where('status', StudentStatus::Complete)->count())->toBe(2)
        ->and(Student::where('status', StudentStatus::Expired)->count())->toBe(2);

    foreach (Branch::cases() as $branch) {
        expect(Student::where('branch', $branch)->exists())->toBeTrue()
            ->and(Payment::where('branch', $branch)->exists())->toBeTrue()
            ->and(Schedule::where('branch', $branch)->where('night_fee', 0)->exists())->toBeTrue()
            ->and(Schedule::where('branch', $branch)->where('night_fee', Schedule::NIGHT_FEE_AMOUNT)->exists())->toBeTrue();
    }

    expect(Payment::where('payment_method', PaymentMethod::Transfer)->exists())->toBeTrue()
        ->and(Payment::where('payment_method', PaymentMethod::Cash)->exists())->toBeTrue()
        ->and(Payment::where('status', PaymentStatus::Approved)->exists())->toBeTrue()
        ->and(Payment::where('status', PaymentStatus::Rejected)->exists())->toBeTrue();

    $distinctPaymentMonths = Payment::all()
        ->map(fn (Payment $payment): string => $payment->created_at->format('Y-m'))
        ->unique();

    expect($distinctPaymentMonths->count())->toBeGreaterThanOrEqual(10);

    $todayDate = now()->toDateString();

    expect(
        Schedule::whereDate('session_date', $todayDate)
            ->where('status', ScheduleStatus::Complete)
            ->where('night_fee', Schedule::NIGHT_FEE_AMOUNT)
            ->exists()
    )->toBeTrue()
        ->and(
            Payment::whereDate('created_at', $todayDate)
                ->where('status', PaymentStatus::Approved)
                ->exists()
        )->toBeTrue();

    foreach (Student::with(['packet', 'payments', 'schedules'])->get() as $student) {
        expect($student->payments->pluck('created_at')->unique()->count())->toBe(10);

        $latestPaymentOverall = $student->payments->sortByDesc('created_at')->first();
        $latestApprovedPayment = $student->payments
            ->where('status', PaymentStatus::Approved)
            ->sortByDesc('created_at')
            ->first();

        expect($latestApprovedPayment)->not->toBeNull()
            ->and($latestPaymentOverall?->id)->toBe($latestApprovedPayment->id)
            ->and($latestApprovedPayment->packet_id)->toBe($student->packet_id)
            ->and($latestApprovedPayment->branch)->toBe($student->branch);

        $latestPaymentDate = $latestApprovedPayment->created_at->toDateString();

        foreach ($student->schedules as $schedule) {
            expect($schedule->session_date->toDateString() >= $latestPaymentDate)->toBeTrue()
                ->and($schedule->created_at->gte($latestApprovedPayment->created_at))->toBeTrue();
        }

        foreach ($student->schedules->where('status', ScheduleStatus::Complete) as $completeSchedule) {
            expect($completeSchedule->session_date->toDateString() >= $latestPaymentDate)->toBeTrue();
        }

        $completeCount = $student->schedules->where('status', ScheduleStatus::Complete)->count();
        expect($student->remaining_quota)->toBe($student->packet->training_quota - $completeCount);
    }
});
