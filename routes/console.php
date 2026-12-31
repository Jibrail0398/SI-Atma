<?php

use App\Actions\Schedules\SyncScheduleStatusesAction;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('schedules:sync-statuses', function (SyncScheduleStatusesAction $syncStatuses): void {
    $updated = $syncStatuses->execute();
    $this->info("Berhasil memperbarui {$updated} status sesi jadwal.");
})->purpose('Perbarui otomatis status sesi jadwal berdasarkan jam saat ini');

Schedule::command('schedules:sync-statuses')
    ->everyMinute()
    ->withoutOverlapping();
