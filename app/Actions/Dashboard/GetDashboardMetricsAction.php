<?php

namespace App\Actions\Dashboard;

use App\Actions\Schedules\SyncScheduleStatusesAction;
use App\Enums\Branch;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class GetDashboardMetricsAction
{
    public function __construct(private readonly SyncScheduleStatusesAction $syncScheduleStatuses) {}

    /**
     * @return array<string, mixed>
     */
    public function execute(
        string $period = 'monthly',
        ?string $branch = null,
        ?string $date = null,
        ?string $month = null,
        ?int $year = null,
    ): array {
        $this->syncScheduleStatuses->execute();

        $normalizedPeriod = in_array($period, ['daily', 'weekly', 'monthly', 'yearly'], true)
            ? $period
            : 'monthly';

        $selectedBranch = ($branch !== null && in_array($branch, Branch::values(), true))
            ? $branch
            : null;

        [$start, $end, $periodLabel] = $this->resolvePeriodRange($normalizedPeriod, $date, $month, $year);

        $paymentsQuery = Payment::query()
            ->with(['student', 'packet'])
            ->whereBetween('created_at', [$start, $end])
            ->when($selectedBranch !== null, static fn ($query) => $query->where('branch', $selectedBranch));

        $payments = (clone $paymentsQuery)->orderByDesc('created_at')->get();

        $approvedPayments = $payments->where('status', PaymentStatus::Approved);
        $packageRevenue = (int) $approvedPayments->sum('amount');

        $schedulesQuery = Schedule::query()
            ->with(['student', 'instructor', 'car'])
            ->whereDate('session_date', '>=', $start->toDateString())
            ->whereDate('session_date', '<=', $end->toDateString())
            ->when($selectedBranch !== null, static fn ($query) => $query->where('branch', $selectedBranch));

        $schedules = (clone $schedulesQuery)
            ->orderByDesc('session_date')
            ->orderBy('time_slot')
            ->get();

        $completedSchedules = $schedules->where('status', ScheduleStatus::Complete);
        $nightFeeRevenue = (int) $completedSchedules->sum('night_fee');
        $totalRevenue = $packageRevenue + $nightFeeRevenue;

        $studentBaseQuery = Student::query()
            ->when($selectedBranch !== null, static fn ($query) => $query->where('branch', $selectedBranch));

        $newStudentsCount = (clone $studentBaseQuery)
            ->whereBetween('created_at', [$start, $end])
            ->count();

        $activeStudentsCount = (clone $studentBaseQuery)->where('status', StudentStatus::Active)->count();
        $completeStudentsCount = (clone $studentBaseQuery)->where('status', StudentStatus::Complete)->count();
        $expiredStudentsCount = (clone $studentBaseQuery)->where('status', StudentStatus::Expired)->count();

        $trend = $this->buildTrendSeries($normalizedPeriod, $start, $end, $approvedPayments, $completedSchedules);

        $instructorUtilization = $completedSchedules
            ->groupBy('instructor_id')
            ->map(static function (Collection $items): array {
                /** @var Schedule $first */
                $first = $items->first();

                return [
                    'name' => $first->instructor?->name ?? 'Instruktur Terhapus',
                    'sessions' => $items->count(),
                    'night_sessions' => $items->where('night_fee', '>', 0)->count(),
                ];
            })
            ->sortByDesc('sessions')
            ->values()
            ->all();

        $carUtilization = $completedSchedules
            ->groupBy('car_id')
            ->map(static function (Collection $items): array {
                /** @var Schedule $first */
                $first = $items->first();

                return [
                    'label' => $first->car
                        ? "{$first->car->brand} ({$first->car->license_plate})"
                        : 'Mobil Terhapus',
                    'car_type' => $first->car?->car_type?->label() ?? '-',
                    'sessions' => $items->count(),
                ];
            })
            ->sortByDesc('sessions')
            ->values()
            ->all();

        return [
            'filters' => [
                'period' => $normalizedPeriod,
                'branch' => $selectedBranch ?? 'Semua',
                'date' => $date ?? $start->toDateString(),
                'month' => $month ?? $start->format('Y-m'),
                'year' => $year ?? (int) $start->format('Y'),
                'period_label' => $periodLabel,
                'start' => $start,
                'end' => $end,
            ],
            'revenue' => [
                'package' => $packageRevenue,
                'night_fee' => $nightFeeRevenue,
                'total' => $totalRevenue,
                'approved_payments_count' => $approvedPayments->count(),
                'rejected_payments_count' => $payments->where('status', PaymentStatus::Rejected)->count(),
            ],
            'students' => [
                'new_in_period' => $newStudentsCount,
                'active' => $activeStudentsCount,
                'complete' => $completeStudentsCount,
                'expired' => $expiredStudentsCount,
                'total' => $activeStudentsCount + $completeStudentsCount + $expiredStudentsCount,
            ],
            'schedules' => [
                'total' => $schedules->count(),
                'complete' => $completedSchedules->count(),
                'not_started' => $schedules->where('status', ScheduleStatus::NotStarted)->count(),
                'on_going' => $schedules->where('status', ScheduleStatus::OnGoing)->count(),
                'cancelled' => $schedules->where('status', ScheduleStatus::Cancelled)->count(),
                'night_sessions' => $completedSchedules->where('night_fee', '>', 0)->count(),
            ],
            'trend' => $trend,
            'instructor_utilization' => $instructorUtilization,
            'car_utilization' => $carUtilization,
            'payments_collection' => $payments,
            'schedules_collection' => $schedules,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function resolvePeriodRange(string $period, ?string $date, ?string $month, ?int $year): array
    {
        $now = now();

        if ($period === 'daily') {
            $anchor = $this->safeParseDate($date, $now);

            return [
                $anchor->copy()->startOfDay(),
                $anchor->copy()->endOfDay(),
                'Harian: '.$anchor->translatedFormat('d M Y'),
            ];
        }

        if ($period === 'weekly') {
            $anchor = $this->safeParseDate($date, $now);
            $start = $anchor->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $end = $anchor->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();

            return [
                $start,
                $end,
                'Mingguan: '.$start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y'),
            ];
        }

        if ($period === 'yearly') {
            $targetYear = ($year !== null && $year >= 2000 && $year <= 2100) ? $year : (int) $now->format('Y');
            $start = Carbon::create($targetYear, 1, 1)->startOfDay();
            $end = Carbon::create($targetYear, 12, 31)->endOfDay();

            return [
                $start,
                $end,
                "Tahunan: {$targetYear}",
            ];
        }

        $anchor = $month !== null && preg_match('/^\d{4}-\d{2}$/', $month) === 1
            ? Carbon::createFromFormat('Y-m', $month)->startOfMonth()
            : $now->copy()->startOfMonth();

        return [
            $anchor->copy()->startOfMonth()->startOfDay(),
            $anchor->copy()->endOfMonth()->endOfDay(),
            'Bulanan: '.$anchor->translatedFormat('F Y'),
        ];
    }

    private function safeParseDate(?string $date, Carbon $fallback): Carbon
    {
        if ($date === null || trim($date) === '') {
            return $fallback->copy();
        }

        try {
            return Carbon::parse($date);
        } catch (\Throwable) {
            return $fallback->copy();
        }
    }

    /**
     * @param  Collection<int, Payment>  $approvedPayments
     * @param  Collection<int, Schedule>  $completedSchedules
     * @return list<array{label: string, package: int, night_fee: int, total: int}>
     */
    private function buildTrendSeries(
        string $period,
        Carbon $start,
        Carbon $end,
        Collection $approvedPayments,
        Collection $completedSchedules,
    ): array {
        $buckets = [];

        if ($period === 'yearly') {
            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('%04d-%02d', (int) $start->format('Y'), $m);
                $label = Carbon::create((int) $start->format('Y'), $m, 1)->translatedFormat('M');
                $buckets[$key] = ['label' => $label, 'package' => 0, 'night_fee' => 0, 'total' => 0];
            }

            foreach ($approvedPayments as $payment) {
                $key = $payment->created_at->format('Y-m');
                if (isset($buckets[$key])) {
                    $buckets[$key]['package'] += $payment->amount;
                    $buckets[$key]['total'] += $payment->amount;
                }
            }

            foreach ($completedSchedules as $schedule) {
                $key = $schedule->session_date->format('Y-m');
                if (isset($buckets[$key])) {
                    $buckets[$key]['night_fee'] += $schedule->night_fee;
                    $buckets[$key]['total'] += $schedule->night_fee;
                }
            }

            return array_values($buckets);
        }

        $cursor = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        while ($cursor->lte($endDay)) {
            $key = $cursor->toDateString();
            $label = $period === 'monthly'
                ? $cursor->format('d')
                : $cursor->translatedFormat('D, d M');
            $buckets[$key] = ['label' => $label, 'package' => 0, 'night_fee' => 0, 'total' => 0];
            $cursor->addDay();
        }

        foreach ($approvedPayments as $payment) {
            $key = $payment->created_at->toDateString();
            if (isset($buckets[$key])) {
                $buckets[$key]['package'] += $payment->amount;
                $buckets[$key]['total'] += $payment->amount;
            }
        }

        foreach ($completedSchedules as $schedule) {
            $key = $schedule->session_date->toDateString();
            if (isset($buckets[$key])) {
                $buckets[$key]['night_fee'] += $schedule->night_fee;
                $buckets[$key]['total'] += $schedule->night_fee;
            }
        }

        return array_values($buckets);
    }
}
