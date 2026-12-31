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
