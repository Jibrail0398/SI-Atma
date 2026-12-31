<?php

namespace App\Http\Controllers\Instructor;

use App\Actions\Schedules\CalculateCalendarAvailabilityAction;
use App\Actions\Schedules\SyncScheduleStatusesAction;
use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(
        Request $request,
        CalculateCalendarAvailabilityAction $calculateAvailability,
        SyncScheduleStatusesAction $syncStatuses,
    ): View {
        $syncStatuses->execute();

        $anchorDate = $this->parseAnchorDate($request->query('date') ? (string) $request->query('date') : null);
        $weekStart = $anchorDate->copy()->startOfWeek(Carbon::MONDAY);

        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $dates[] = $weekStart->copy()->addDays($i);
        }

        $availability = $calculateAvailability->execute($dates);

        $schedules = Schedule::query()
            ->with(['student.packet', 'instructor', 'car'])
            ->where('instructor_id', $request->user()->id)
            ->whereDate('session_date', '>=', $dates[0]->toDateString())
            ->whereDate('session_date', '<=', $dates[6]->toDateString())
            ->orderBy('session_date')
            ->orderBy('time_slot')
            ->get();

        $schedulesByDateAndSlot = [];
        foreach ($schedules as $schedule) {
            $schedulesByDateAndSlot[$schedule->session_date->toDateString()][$schedule->time_slot][] = $schedule;
        }

        return view('instructor.schedules.index', [
            'anchorDate' => $anchorDate,
            'dates' => $dates,
            'prevWeekDate' => $weekStart->copy()->subWeek()->toDateString(),
            'nextWeekDate' => $weekStart->copy()->addWeek()->toDateString(),
            'availability' => $availability,
            'schedulesByDateAndSlot' => $schedulesByDateAndSlot,
        ]);
    }

    private function parseAnchorDate(?string $date): Carbon
    {
        if ($date === null || trim($date) === '') {
            return now()->startOfDay();
        }

        try {
            return Carbon::parse($date)->startOfDay();
        } catch (\Throwable) {
            return now()->startOfDay();
        }
    }
}
