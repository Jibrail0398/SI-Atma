<?php

use App\Models\InstructorHoliday;
use App\Models\User;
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
    \App\Models\Schedule::factory()->notStarted()->create([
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
