<?php

use App\Enums\Branch;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Enums\UserBranch;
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

test('branch-specific admin can only view and manage students in their own branch', function () {
    $margasariAdmin = User::factory()->admin()->forBranch(UserBranch::Margasari)->create();
    $packet = Packet::factory()->manual()->create();

    $margasariStudent = Student::factory()->active()->forBranch(Branch::Margasari)->create([
        'name' => 'Siswa Margasari',
        'packet_id' => $packet->id,
    ]);
    $wirasabaStudent = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'name' => 'Siswa Wirasaba',
        'packet_id' => $packet->id,
    ]);

    // Index always scopes to Margasari even if query requests Wirasaba
    $this->actingAs($margasariAdmin)
        ->get(route('admin.students.index', ['branch' => Branch::Wirasaba->value]))
        ->assertOk()
        ->assertSee('Siswa Margasari')
        ->assertDontSee('Siswa Wirasaba');

    // Cannot update another branch's student
    $this->actingAs($margasariAdmin)
        ->put(route('admin.students.update', $wirasabaStudent), [
            'name' => 'Diubah Paksa',
            'phone' => '081200000001',
            'address' => 'Jl. Test',
            'branch' => Branch::Wirasaba->value,
            'status' => StudentStatus::Active->value,
        ])
        ->assertForbidden();

    expect($wirasabaStudent->fresh()->name)->toBe('Siswa Wirasaba');

    // Cannot move own branch's student to another branch
    $this->actingAs($margasariAdmin)
        ->put(route('admin.students.update', $margasariStudent), [
            'name' => 'Siswa Margasari Pindah',
            'phone' => '081200000002',
            'address' => 'Jl. Margasari',
            'branch' => Branch::GaluhMas->value,
            'status' => StudentStatus::Active->value,
        ])
        ->assertForbidden();

    expect($margasariStudent->fresh()->branch)->toBe(Branch::Margasari);

    // Can update own branch's student
    $this->actingAs($margasariAdmin)
        ->put(route('admin.students.update', $margasariStudent), [
            'name' => 'Siswa Margasari Baru',
            'phone' => '081200000002',
            'address' => 'Jl. Margasari 12',
            'branch' => Branch::Margasari->value,
            'status' => StudentStatus::Active->value,
        ])
        ->assertRedirect(route('admin.students.index'));

    expect($margasariStudent->fresh()->name)->toBe('Siswa Margasari Baru');

    // Cannot delete another branch's student, can delete own branch's student
    $this->actingAs($margasariAdmin)
        ->delete(route('admin.students.destroy', $wirasabaStudent))
        ->assertForbidden();
    expect($wirasabaStudent->fresh()->trashed())->toBeFalse();

    $this->actingAs($margasariAdmin)
        ->delete(route('admin.students.destroy', $margasariStudent))
        ->assertRedirect(route('admin.students.index'));
    expect($margasariStudent->fresh()->trashed())->toBeTrue();
});

test('branch-specific admin can only view and manage schedules in their own branch', function () {
    $margasariAdmin = User::factory()->admin()->forBranch(UserBranch::Margasari)->create();
    $instructor = User::factory()->instructor()->forTeachingBranches(Branch::cases())->create();
    $packet = Packet::factory()->manual()->create(['training_quota' => 5]);
    $carA = Car::factory()->manual()->create();
    $carB = Car::factory()->manual()->create();

    $margasariStudent = Student::factory()->active()->forBranch(Branch::Margasari)->create([
        'name' => 'Budi Margasari',
        'packet_id' => $packet->id,
        'remaining_quota' => 5,
    ]);
    $wirasabaStudent = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'name' => 'Andi Wirasaba',
        'packet_id' => $packet->id,
        'remaining_quota' => 5,
    ]);

    $sessionDate = now()->addDays(2)->toDateString();

    $margasariSchedule = Schedule::factory()->notStarted()->create([
        'branch' => Branch::Margasari,
        'session_date' => $sessionDate,
        'time_slot' => '08:00-09:00',
        'student_id' => $margasariStudent->id,
        'instructor_id' => $instructor->id,
        'car_id' => $carA->id,
    ]);

    $wirasabaSchedule = Schedule::factory()->notStarted()->create([
        'branch' => Branch::Wirasaba,
        'session_date' => $sessionDate,
        'time_slot' => '09:00-10:00',
        'student_id' => $wirasabaStudent->id,
        'instructor_id' => $instructor->id,
        'car_id' => $carB->id,
    ]);

    // Index forces Margasari even if ?branch=Wirasaba is requested
    $this->actingAs($margasariAdmin)
        ->get(route('admin.schedules.index', [
            'branch' => Branch::Wirasaba->value,
            'date' => $sessionDate,
        ]))
        ->assertOk()
        ->assertSee('Budi Margasari')
        ->assertDontSee('Andi Wirasaba');

    // Availability endpoint blocks other branches, allows own branch
    $this->actingAs($margasariAdmin)
        ->getJson(route('admin.schedules.availability', [
            'branch' => Branch::Wirasaba->value,
            'session_date' => $sessionDate,
            'time_slot' => '10:00-11:00',
        ]))
        ->assertForbidden();

    $this->actingAs($margasariAdmin)
        ->getJson(route('admin.schedules.availability', [
            'branch' => Branch::Margasari->value,
            'session_date' => $sessionDate,
            'time_slot' => '10:00-11:00',
        ]))
        ->assertOk();

    // Cannot create schedule for student in another branch
    $this->actingAs($margasariAdmin)
        ->post(route('admin.schedules.store'), [
            'session_date' => $sessionDate,
            'time_slot' => '10:00-11:00',
            'student_id' => $wirasabaStudent->id,
            'instructor_id' => $instructor->id,
            'car_id' => $carA->id,
        ])
        ->assertForbidden();

    // Can create schedule for student in own branch
    $this->actingAs($margasariAdmin)
        ->post(route('admin.schedules.store'), [
            'session_date' => $sessionDate,
            'time_slot' => '10:00-11:00',
            'student_id' => $margasariStudent->id,
            'instructor_id' => $instructor->id,
            'car_id' => $carA->id,
        ])
        ->assertRedirect();

    // Cannot update or delete schedule in another branch
    $this->actingAs($margasariAdmin)
        ->put(route('admin.schedules.update', $wirasabaSchedule), [
            'session_date' => $sessionDate,
            'time_slot' => '11:00-12:00',
            'instructor_id' => $instructor->id,
            'car_id' => $carB->id,
            'status' => ScheduleStatus::NotStarted->value,
        ])
        ->assertForbidden();

    $this->actingAs($margasariAdmin)
        ->delete(route('admin.schedules.destroy', $wirasabaSchedule))
        ->assertForbidden();

    expect($wirasabaSchedule->fresh()->trashed())->toBeFalse();

    // Can update and delete schedule in own branch
    $this->actingAs($margasariAdmin)
        ->put(route('admin.schedules.update', $margasariSchedule), [
            'session_date' => $sessionDate,
            'time_slot' => '11:00-12:00',
            'instructor_id' => $instructor->id,
            'car_id' => $carA->id,
            'status' => ScheduleStatus::NotStarted->value,
        ])
        ->assertRedirect();

    expect($margasariSchedule->fresh()->time_slot)->toBe('11:00-12:00');

    $this->actingAs($margasariAdmin)
        ->delete(route('admin.schedules.destroy', $margasariSchedule))
        ->assertRedirect();

    expect($margasariSchedule->fresh()->trashed())->toBeTrue();
});

test('branch-specific admin is restricted to their own branch in payments, dashboard, and admin management', function () {
    $margasariAdmin = User::factory()->admin()->forBranch(UserBranch::Margasari)->create([
        'name' => 'Admin Margasari',
    ]);
    $wirasabaAdmin = User::factory()->admin()->forBranch(UserBranch::Wirasaba)->create([
        'name' => 'Admin Wirasaba',
    ]);
    $allBranchAdmin = User::factory()->admin()->forBranch(UserBranch::All)->create([
        'name' => 'Admin Pusat',
    ]);

    $packet = Packet::factory()->manual()->create(['training_quota' => 6, 'price' => 600000]);

    $margasariStudent = Student::factory()->complete()->forBranch(Branch::Margasari)->create([
        'name' => 'Bayar Margasari',
        'packet_id' => $packet->id,
        'remaining_quota' => 0,
    ]);
    $wirasabaStudent = Student::factory()->complete()->forBranch(Branch::Wirasaba)->create([
        'name' => 'Bayar Wirasaba',
        'packet_id' => $packet->id,
        'remaining_quota' => 0,
    ]);

    $margasariPayment = Payment::factory()->create([
        'student_id' => $margasariStudent->id,
        'packet_id' => $packet->id,
        'branch' => Branch::Margasari,
        'amount' => 600000,
        'payment_method' => PaymentMethod::Cash,
        'status' => PaymentStatus::Approved,
    ]);
    $wirasabaPayment = Payment::factory()->create([
        'student_id' => $wirasabaStudent->id,
        'packet_id' => $packet->id,
        'branch' => Branch::Wirasaba,
        'amount' => 600000,
        'payment_method' => PaymentMethod::Cash,
        'status' => PaymentStatus::Approved,
    ]);

    // Payments index scopes to Margasari
    $this->actingAs($margasariAdmin)
        ->get(route('admin.payments.index', ['branch' => Branch::Wirasaba->value]))
        ->assertOk()
        ->assertSee('Bayar Margasari')
        ->assertDontSee('Bayar Wirasaba');

    // Cannot create payment for Wirasaba or existing Wirasaba student
    $this->actingAs($margasariAdmin)
        ->post(route('admin.payments.store'), [
            'student_mode' => 'new',
            'student_name' => 'Siswa Baru Wirasaba',
            'student_phone' => '081299990001',
            'student_address' => 'Jl. Wirasaba',
            'branch' => Branch::Wirasaba->value,
            'packet_id' => $packet->id,
            'payment_method' => PaymentMethod::Cash->value,
        ])
        ->assertForbidden();

    $this->actingAs($margasariAdmin)
        ->post(route('admin.payments.store'), [
            'student_mode' => 'existing',
            'student_id' => $wirasabaStudent->id,
            'branch' => Branch::Margasari->value,
            'packet_id' => $packet->id,
            'payment_method' => PaymentMethod::Cash->value,
        ])
        ->assertForbidden();

    // Cannot update/delete Wirasaba payment or move Margasari payment to Wirasaba
    $this->actingAs($margasariAdmin)
        ->put(route('admin.payments.update', $wirasabaPayment), [
            'branch' => Branch::Wirasaba->value,
            'packet_id' => $packet->id,
            'payment_method' => PaymentMethod::Cash->value,
            'status' => PaymentStatus::Approved->value,
        ])
        ->assertForbidden();

    $this->actingAs($margasariAdmin)
        ->put(route('admin.payments.update', $margasariPayment), [
            'branch' => Branch::Wirasaba->value,
            'packet_id' => $packet->id,
            'payment_method' => PaymentMethod::Cash->value,
            'status' => PaymentStatus::Approved->value,
        ])
        ->assertForbidden();

    $this->actingAs($margasariAdmin)
        ->delete(route('admin.payments.destroy', $wirasabaPayment))
        ->assertForbidden();

    // Dashboard forces Margasari metrics even when requesting Semua or Wirasaba
    $this->actingAs($margasariAdmin)
        ->get(route('admin.dashboard', ['branch' => 'Semua']))
        ->assertOk()
        ->assertSee('Cabang: Margasari')
        ->assertDontSee('option value="Semua"', false);

    // Admin management scopes to Margasari and blocks privilege escalation to Semua / other branches
    $this->actingAs($margasariAdmin)
        ->get(route('admin.admins.index'))
        ->assertOk()
        ->assertSee('Admin Margasari')
        ->assertDontSee('Admin Wirasaba')
        ->assertDontSee('Admin Pusat');

    $this->actingAs($margasariAdmin)
        ->post(route('admin.admins.store'), [
            'name' => 'Admin Eskalasi',
            'username' => 'admin_eskalasi',
            'password' => 'password123',
            'phone' => '081200001111',
            'branch' => UserBranch::All->value,
            'address' => 'Jl. Pusat',
        ])
        ->assertForbidden();

    $this->actingAs($margasariAdmin)
        ->put(route('admin.admins.update', $margasariAdmin), [
            'name' => 'Admin Margasari',
            'username' => $margasariAdmin->username,
            'phone' => $margasariAdmin->phone,
            'branch' => UserBranch::All->value,
            'address' => $margasariAdmin->address,
        ])
        ->assertForbidden();

    $this->actingAs($margasariAdmin)
        ->delete(route('admin.admins.destroy', $wirasabaAdmin))
        ->assertForbidden();

    $this->actingAs($margasariAdmin)
        ->delete(route('admin.admins.destroy', $allBranchAdmin))
        ->assertForbidden();
});

test('all-branch admin can access and manage students and schedules across all branches', function () {
    $allBranchAdmin = User::factory()->admin()->forBranch(UserBranch::All)->create();
    $instructor = User::factory()->instructor()->forTeachingBranches(Branch::cases())->create();
    $packet = Packet::factory()->manual()->create(['training_quota' => 5]);
    $carA = Car::factory()->manual()->create();
    $carB = Car::factory()->manual()->create();

    $margasariStudent = Student::factory()->active()->forBranch(Branch::Margasari)->create([
        'name' => 'Lintas Margasari',
        'packet_id' => $packet->id,
        'remaining_quota' => 5,
    ]);
    $wirasabaStudent = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'name' => 'Lintas Wirasaba',
        'packet_id' => $packet->id,
        'remaining_quota' => 5,
    ]);

    $this->actingAs($allBranchAdmin)
        ->get(route('admin.students.index'))
        ->assertOk()
        ->assertSee('Lintas Margasari')
        ->assertSee('Lintas Wirasaba');

    $sessionDate = now()->addDays(2)->toDateString();

    $this->actingAs($allBranchAdmin)
        ->post(route('admin.schedules.store'), [
            'session_date' => $sessionDate,
            'time_slot' => '08:00-09:00',
            'student_id' => $margasariStudent->id,
            'instructor_id' => $instructor->id,
            'car_id' => $carA->id,
        ])
        ->assertRedirect();

    $this->actingAs($allBranchAdmin)
        ->post(route('admin.schedules.store'), [
            'session_date' => $sessionDate,
            'time_slot' => '09:00-10:00',
            'student_id' => $wirasabaStudent->id,
            'instructor_id' => $instructor->id,
            'car_id' => $carB->id,
        ])
        ->assertRedirect();

    expect(Schedule::where('branch', Branch::Margasari)->count())->toBe(1)
        ->and(Schedule::where('branch', Branch::Wirasaba)->count())->toBe(1);
});
