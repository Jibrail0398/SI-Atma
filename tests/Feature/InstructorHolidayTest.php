<?php

use App\Actions\Schedules\CalculateCalendarAvailabilityAction;
use App\Enums\Branch;
use App\Enums\ScheduleStatus;
use App\Models\Car;
use App\Models\InstructorHoliday;
use App\Models\Packet;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('instructor holiday links to instructor, enforces unique date per instructor, and exposes helper checks', function () {
    $instructor = User::factory()->instructor()->create();
    $otherInstructor = User::factory()->instructor()->create();

    $holiday = InstructorHoliday::factory()->create([
        'instructor_id' => $instructor->id,
        'holiday_date' => '2026-07-10',
        'reason' => 'Cuti Keluarga',
    ]);

    expect($holiday->instructor->id)->toBe($instructor->id)
        ->and($holiday->holiday_date->toDateString())->toBe('2026-07-10')
        ->and($instructor->holidays)->toHaveCount(1)
        ->and($instructor->isOnHolidayOn('2026-07-10'))->toBeTrue()
        ->and($instructor->isOnHolidayOn('2026-07-11'))->toBeFalse()
        ->and(User::query()->notOnHolidayOn('2026-07-10')->pluck('id')->all())
        ->not->toContain($instructor->id)
        ->toContain($otherInstructor->id);

    expect(fn () => InstructorHoliday::factory()->create([
        'instructor_id' => $instructor->id,
        'holiday_date' => '2026-07-10',
    ]))->toThrow(QueryException::class);
});

test('admin can add and delete instructor holidays and rejects duplicates, active-schedule conflicts, and mismatched routes', function () {
    $this->withoutVite();

    $admin = User::factory()->admin()->create();
    $instructor = User::factory()->instructor()->create(['name' => 'Budi Santoso']);
    $otherInstructor = User::factory()->instructor()->create();

    // Add holiday succeeds
    $this->actingAs($admin)
        ->post(route('admin.instructors.holidays.store', $instructor), [
            'holiday_date' => '2026-07-15',
            'reason' => 'Libur Pribadi',
        ])
        ->assertRedirect(route('admin.instructors.index'))
        ->assertSessionHas('toast_success');

    $holiday = InstructorHoliday::where('instructor_id', $instructor->id)->firstOrFail();
    expect($holiday->holiday_date->toDateString())->toBe('2026-07-15')
        ->and($holiday->reason)->toBe('Libur Pribadi');

    // Duplicate date for same instructor rejected gracefully
    $this->actingAs($admin)
        ->post(route('admin.instructors.holidays.store', $instructor), [
            'holiday_date' => '2026-07-15',
            'reason' => 'Duplikat',
        ])
        ->assertSessionHas('toast_error');

    // Adding holiday on a date with an active schedule is rejected
    Schedule::factory()->notStarted()->create([
        'instructor_id' => $instructor->id,
        'session_date' => '2026-07-20',
        'time_slot' => '09:00-10:00',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.instructors.holidays.store', $instructor), [
            'holiday_date' => '2026-07-20',
            'reason' => 'Bentrok',
        ])
        ->assertSessionHas('toast_error');

    expect(InstructorHoliday::whereDate('holiday_date', '2026-07-20')->exists())->toBeFalse();

    // Instructors index displays holiday button and data
    $this->actingAs($admin)
        ->get(route('admin.instructors.index'))
        ->assertOk()
        ->assertSee('Jadwal Libur')
        ->assertSee('Budi Santoso');

    // Deleting with mismatched instructor returns 404
    $this->actingAs($admin)
        ->delete(route('admin.instructors.holidays.destroy', [$otherInstructor, $holiday]))
        ->assertNotFound();

    // Posting with non-instructor user returns 404
    $this->actingAs($admin)
        ->post(route('admin.instructors.holidays.store', $admin), [
            'holiday_date' => '2026-07-25',
        ])
        ->assertNotFound();

    // Deleting own holiday succeeds
    $this->actingAs($admin)
        ->delete(route('admin.instructors.holidays.destroy', [$instructor, $holiday]))
        ->assertRedirect(route('admin.instructors.index'))
        ->assertSessionHas('toast_success');

    expect(InstructorHoliday::count())->toBe(0);
});

test('schedule creation and update reject instructors on holiday and calendar marks slots full when no instructor is available', function () {
    $this->withoutVite();

    $admin = User::factory()->admin()->create();
    $asep = User::factory()->instructor()->forTeachingBranches([Branch::Wirasaba])->create(['name' => 'Asep']);
    $car = Car::factory()->manual()->create();
    $packet = Packet::factory()->manual()->create(['training_quota' => 5]);
    $student = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 5,
    ]);

    $holidayDate = now()->addDays(3)->toDateString();
    $workDate = now()->addDays(4)->toDateString();

    InstructorHoliday::factory()->create([
        'instructor_id' => $asep->id,
        'holiday_date' => $holidayDate,
    ]);

    // Creating schedule on Asep's holiday is rejected
    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'branch' => Branch::Wirasaba->value,
            'session_date' => $holidayDate,
            'time_slot' => '09:00-10:00',
            'student_id' => $student->id,
            'instructor_id' => $asep->id,
            'car_id' => $car->id,
        ])
        ->assertSessionHas('toast_error');

    expect(Schedule::count())->toBe(0);

    // Calendar availability marks holidayDate as full (0 free instructors across all 12 slots) and workDate as available
    $availability = app(CalculateCalendarAvailabilityAction::class)->execute([
        Carbon::parse($holidayDate),
        Carbon::parse($workDate),
    ], Branch::Wirasaba);

    expect($availability['days'][$holidayDate]['is_full'])->toBeTrue()
        ->and($availability['days'][$holidayDate]['slots']['09:00-10:00']['free_instructors'])->toBe(0)
        ->and($availability['days'][$holidayDate]['slots']['09:00-10:00']['is_full'])->toBeTrue()
        ->and($availability['days'][$workDate]['is_full'])->toBeFalse()
        ->and($availability['days'][$workDate]['slots']['09:00-10:00']['free_instructors'])->toBe(1);

    // Creating on workDate succeeds, then moving to holidayDate is rejected
    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'branch' => Branch::Wirasaba->value,
            'session_date' => $workDate,
            'time_slot' => '09:00-10:00',
            'student_id' => $student->id,
            'instructor_id' => $asep->id,
            'car_id' => $car->id,
        ])
        ->assertRedirect();

    $schedule = Schedule::firstOrFail();

    $this->actingAs($admin)
        ->put(route('admin.schedules.update', $schedule), [
            'branch' => Branch::Wirasaba->value,
            'session_date' => $holidayDate,
            'time_slot' => '09:00-10:00',
            'instructor_id' => $asep->id,
            'car_id' => $car->id,
            'status' => ScheduleStatus::NotStarted->value,
        ])
        ->assertSessionHas('toast_error');

    expect($schedule->fresh()->session_date->toDateString())->toBe($workDate);
});

test('schedule availability API and calendar view expose holiday instructors as Sedang Libur and exclude them from available IDs', function () {
    $this->withoutVite();

    $admin = User::factory()->admin()->create();
    $asep = User::factory()->instructor()->forTeachingBranches([Branch::GaluhMas])->create(['name' => 'Asep']);
    $budi = User::factory()->instructor()->forTeachingBranches([Branch::GaluhMas])->create(['name' => 'Budi']);

    $holidayDate = now()->addDays(2)->toDateString();

    InstructorHoliday::factory()->create([
        'instructor_id' => $asep->id,
        'holiday_date' => $holidayDate,
        'reason' => 'Cuti',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.schedules.availability', [
            'branch' => Branch::GaluhMas->value,
            'session_date' => $holidayDate,
            'time_slot' => '09:00-10:00',
        ]))
        ->assertOk()
        ->assertJsonPath('holiday_instructor_ids', [$asep->id])
        ->assertJsonPath('available_instructor_ids', [$budi->id]);

    $this->actingAs($admin)
        ->get(route('admin.schedules.index', [
            'branch' => Branch::GaluhMas->value,
            'date' => $holidayDate,
        ]))
        ->assertOk()
        ->assertSee('Sedang Libur')
        ->assertSee('holidayInstructorsByDate');
});

test('admin can add holiday on date with completed schedule and cancel that schedule via edit modal without instructor lockout', function () {
    $this->withoutVite();

    $admin = User::factory()->admin()->create();
    $asep = User::factory()->instructor()->forTeachingBranches([Branch::Wirasaba])->create(['name' => 'Asep']);
    $car = Car::factory()->manual()->create();
    $packet = Packet::factory()->manual()->create(['training_quota' => 5]);
    $student = Student::factory()->active()->forBranch(Branch::Wirasaba)->create([
        'packet_id' => $packet->id,
        'remaining_quota' => 4,
    ]);

    $pastDate = now()->subDay()->toDateString();

    $completedSchedule = Schedule::factory()->complete()->create([
        'branch' => Branch::Wirasaba,
        'session_date' => $pastDate,
        'time_slot' => '09:00-10:00',
        'instructor_id' => $asep->id,
        'student_id' => $student->id,
        'car_id' => $car->id,
    ]);

    // Adding holiday on a date with only a Complete schedule succeeds
    $this->actingAs($admin)
        ->post(route('admin.instructors.holidays.store', $asep), [
            'holiday_date' => $pastDate,
            'reason' => 'Libur Retroaktif',
        ])
        ->assertRedirect(route('admin.instructors.index'))
        ->assertSessionHas('toast_success');

    // Edit modal preserves original_instructor_id and relaxes instructor lock when status is cancelled
    $this->actingAs($admin)
        ->get(route('admin.schedules.index', [
            'branch' => Branch::Wirasaba->value,
            'date' => $pastDate,
        ]))
        ->assertOk()
        ->assertSee('original_instructor_id')
        ->assertSee("editForm.status !== 'cancelled'", false);

    // Cancelling the completed schedule on a holiday date succeeds and restores student quota
    $this->actingAs($admin)
        ->put(route('admin.schedules.update', $completedSchedule), [
            'branch' => Branch::Wirasaba->value,
            'session_date' => $pastDate,
            'time_slot' => '09:00-10:00',
            'instructor_id' => $asep->id,
            'car_id' => $car->id,
            'status' => ScheduleStatus::Cancelled->value,
        ])
        ->assertRedirect();

    expect($completedSchedule->fresh()->status)->toBe(ScheduleStatus::Cancelled)
        ->and($student->fresh()->remaining_quota)->toBe(5);
});
