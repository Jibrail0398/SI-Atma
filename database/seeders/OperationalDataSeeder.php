<?php

namespace Database\Seeders;

use App\Enums\Branch;
use App\Enums\CarType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\Car;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class OperationalDataSeeder extends Seeder
{
    /**
     * Days ago for each student's latest Approved payment (paymentIndex = 9).
     *
     * @var list<int>
     */
    private const LATEST_PAYMENT_DAY_OFFSETS = [0, 3, 10, 12, 14, 16, 17, 18, 19, 20];

    /**
     * Seed 10 students, 100 historical payments, and 100 conflict-free schedules.
     */
    public function run(): void
    {
        $packets = Packet::orderBy('id')->get();
        $manual12Packet = $packets->firstWhere(fn (Packet $p): bool => $p->car_type === CarType::Manual && $p->training_quota === 12);
        $matic12Packet = $packets->firstWhere(fn (Packet $p): bool => $p->car_type === CarType::Matic && $p->training_quota === 12);
        $manual10Packet = $packets->firstWhere(fn (Packet $p): bool => $p->car_type === CarType::Manual && $p->training_quota === 10);
        $matic10Packet = $packets->firstWhere(fn (Packet $p): bool => $p->car_type === CarType::Matic && $p->training_quota === 10);

        if ($manual12Packet === null || $matic12Packet === null || $manual10Packet === null || $matic10Packet === null) {
            throw new RuntimeException('CatalogSeeder must run before OperationalDataSeeder.');
        }

        $instructors = User::where('role', UserRole::Instructor)->orderBy('id')->get()->all();
        $manualCars = Car::where('car_type', CarType::Manual)->orderBy('id')->get()->all();
        $maticCars = Car::where('car_type', CarType::Matic)->orderBy('id')->get()->all();

        if (count($instructors) < 6 || count($manualCars) < 3 || count($maticCars) < 3) {
            throw new RuntimeException('UserSeeder and CatalogSeeder must populate instructors and cars first.');
        }

        $referenceNow = now()->startOfMinute();
        $students = $this->seedStudents($manual12Packet, $matic12Packet, $manual10Packet, $matic10Packet, $referenceNow);

        $this->seedPayments($students, $packets->all(), $referenceNow);
        $this->seedSchedules($students, $instructors, $manualCars, $maticCars, $referenceNow);
    }

    /**
     * Create the 10 deterministic students across Wirasaba, Margasari, and GaluhMas.
     *
     * @return list<array{student: Student, packet: Packet, schedule_statuses: list<ScheduleStatus>}>
     */
    private function seedStudents(
        Packet $manual12Packet,
        Packet $matic12Packet,
        Packet $manual10Packet,
        Packet $matic10Packet,
        Carbon $referenceNow,
    ): array {
        $todayActiveScheduleStatuses = [
            ScheduleStatus::Complete,
            ScheduleStatus::Cancelled,
            ...array_fill(0, 8, ScheduleStatus::OnGoing),
        ];

        $recentActiveScheduleStatuses = [
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Cancelled,
            ...array_fill(0, 6, ScheduleStatus::OnGoing),
        ];

        $activeScheduleStatuses = [
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Cancelled,
            ScheduleStatus::Cancelled,
            ScheduleStatus::OnGoing,
            ScheduleStatus::OnGoing,
        ];

        $completeScheduleStatuses = array_fill(0, 10, ScheduleStatus::Complete);

        $expiredScheduleStatuses = [
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Complete,
            ScheduleStatus::Cancelled,
            ScheduleStatus::Cancelled,
            ScheduleStatus::Cancelled,
            ScheduleStatus::Cancelled,
            ScheduleStatus::Cancelled,
        ];

        /**
         * @var list<array{
         *     name: string,
         *     phone: string,
         *     address: string,
         *     branch: Branch,
         *     packet: Packet,
         *     remaining_quota: int,
         *     status: StudentStatus,
         *     schedule_statuses: list<ScheduleStatus>
         * }> $studentBlueprints
         */
        $studentBlueprints = [
            [
                'name' => 'Andi Saputra',
                'phone' => '081320000101',
                'address' => 'Jl. Surotokunto No. 12, Wirasaba, Karawang Timur',
                'branch' => Branch::Wirasaba,
                'packet' => $manual12Packet,
                'remaining_quota' => 11,
                'status' => StudentStatus::Active,
                'schedule_statuses' => $todayActiveScheduleStatuses,
            ],
            [
                'name' => 'Siti Nurhaliza',
                'phone' => '081320000102',
                'address' => 'Perum Citra Kebun Mas Blok A3, Margasari, Karawang Timur',
                'branch' => Branch::Margasari,
                'packet' => $matic12Packet,
                'remaining_quota' => 9,
                'status' => StudentStatus::Active,
                'schedule_statuses' => $recentActiveScheduleStatuses,
            ],
            [
                'name' => 'Rangga Permana',
                'phone' => '081320000103',
                'address' => 'Cluster Primrose Galuh Mas Blok C7, Telukjambe Timur, Karawang',
                'branch' => Branch::GaluhMas,
                'packet' => $manual12Packet,
                'remaining_quota' => 6,
                'status' => StudentStatus::Active,
                'schedule_statuses' => $activeScheduleStatuses,
            ],
            [
                'name' => 'Dewi Lestari',
                'phone' => '081320000104',
                'address' => 'Perum Adiarsa Baru Blok E5, Wirasaba, Karawang Timur',
                'branch' => Branch::Wirasaba,
                'packet' => $matic12Packet,
                'remaining_quota' => 6,
                'status' => StudentStatus::Active,
                'schedule_statuses' => $activeScheduleStatuses,
            ],
            [
                'name' => 'Fajar Nugroho',
                'phone' => '081320000105',
                'address' => 'Jl. Raya Klari No. 41, Margasari, Karawang Timur',
                'branch' => Branch::Margasari,
                'packet' => $manual12Packet,
                'remaining_quota' => 6,
                'status' => StudentStatus::Active,
                'schedule_statuses' => $activeScheduleStatuses,
            ],
            [
                'name' => 'Nadia Putri',
                'phone' => '081320000106',
                'address' => 'Cluster Courtyard Galuh Mas Blok F11, Telukjambe Timur, Karawang',
                'branch' => Branch::GaluhMas,
                'packet' => $matic12Packet,
                'remaining_quota' => 6,
                'status' => StudentStatus::Active,
                'schedule_statuses' => $activeScheduleStatuses,
            ],
            [
                'name' => 'Ilham Ramadhan',
                'phone' => '081320000107',
                'address' => 'Jl. Warung Bambu No. 9, Wirasaba, Karawang Timur',
                'branch' => Branch::Wirasaba,
                'packet' => $manual10Packet,
                'remaining_quota' => 0,
                'status' => StudentStatus::Complete,
                'schedule_statuses' => $completeScheduleStatuses,
            ],
            [
                'name' => 'Maya Sari',
                'phone' => '081320000108',
                'address' => 'Perum Gading Elok 2 Blok H8, Margasari, Karawang Timur',
                'branch' => Branch::Margasari,
                'packet' => $matic10Packet,
                'remaining_quota' => 0,
                'status' => StudentStatus::Complete,
                'schedule_statuses' => $completeScheduleStatuses,
            ],
            [
                'name' => 'Bayu Anggara',
                'phone' => '081320000109',
                'address' => 'Jl. Bharata Raya Blok K2, Galuh Mas, Telukjambe Timur, Karawang',
                'branch' => Branch::GaluhMas,
                'packet' => $manual10Packet,
                'remaining_quota' => 5,
                'status' => StudentStatus::Expired,
                'schedule_statuses' => $expiredScheduleStatuses,
            ],
            [
                'name' => 'Rina Oktaviani',
                'phone' => '081320000110',
                'address' => 'Perum Johar Indah Blok M4, Wirasaba, Karawang Timur',
                'branch' => Branch::Wirasaba,
                'packet' => $matic10Packet,
                'remaining_quota' => 5,
                'status' => StudentStatus::Expired,
                'schedule_statuses' => $expiredScheduleStatuses,
            ],
        ];

        $seededStudents = [];

        foreach ($studentBlueprints as $index => $blueprint) {
            $student = new Student([
                'name' => $blueprint['name'],
                'phone' => $blueprint['phone'],
                'address' => $blueprint['address'],
                'branch' => $blueprint['branch'],
                'packet_id' => $blueprint['packet']->id,
                'remaining_quota' => $blueprint['remaining_quota'],
                'status' => $blueprint['status'],
            ]);

            $registeredAt = $this->paymentTimestampFor($referenceNow, $index, 0);
            $latestUpdatedAt = $this->paymentTimestampFor($referenceNow, $index, 9);
            $student->created_at = $registeredAt;
            $student->updated_at = $latestUpdatedAt;
            $student->save();

            $seededStudents[] = [
                'student' => $student,
                'packet' => $blueprint['packet'],
                'schedule_statuses' => $blueprint['schedule_statuses'],
            ];
        }

        return $seededStudents;
    }

    /**
     * Create 100 payments (10 per student) spread across the past 12 months.
     *
     * @param  list<array{student: Student, packet: Packet, schedule_statuses: list<ScheduleStatus>}>  $seededStudents
     * @param  list<Packet>  $allPackets
     */
    private function seedPayments(array $seededStudents, array $allPackets, Carbon $referenceNow): void
    {
        $branches = Branch::cases();
        $packetCount = count($allPackets);
        $branchCount = count($branches);

        foreach ($seededStudents as $studentIndex => $entry) {
            $student = $entry['student'];
            $currentPacket = $entry['packet'];

            for ($paymentIndex = 0; $paymentIndex < 10; $paymentIndex++) {
                $isLatestPayment = $paymentIndex === 9;
                $isRejectedPayment = $paymentIndex === 8;

                $packet = $isLatestPayment
                    ? $currentPacket
                    : $allPackets[($studentIndex + $paymentIndex) % $packetCount];

                $branch = $isLatestPayment
                    ? $student->branch
                    : (($paymentIndex % 3 === 0) ? $branches[($studentIndex + $paymentIndex) % $branchCount] : $student->branch);

                $status = $isRejectedPayment ? PaymentStatus::Rejected : PaymentStatus::Approved;
                $paymentMethod = (($studentIndex + $paymentIndex) % 3 === 0)
                    ? PaymentMethod::Cash
                    : PaymentMethod::Transfer;

                $paymentEvidence = $paymentMethod === PaymentMethod::Transfer
                    ? sprintf('payments/dummy-proof-%02d-%02d.jpg', $studentIndex + 1, $paymentIndex + 1)
                    : null;

                $timestamp = $this->paymentTimestampFor($referenceNow, $studentIndex, $paymentIndex);

                $payment = new Payment([
                    'student_id' => $student->id,
                    'packet_id' => $packet->id,
                    'branch' => $branch,
                    'amount' => $packet->price,
                    'payment_method' => $paymentMethod,
                    'payment_evidence' => $paymentEvidence,
                    'status' => $status,
                ]);
                $payment->created_at = $timestamp;
                $payment->updated_at = $timestamp;
                $payment->save();
            }
        }
    }

    /**
     * Compute a strictly chronological timestamp across the past 12 months for a student's payment history.
     */
    private function paymentTimestampFor(Carbon $referenceNow, int $studentIndex, int $paymentIndex): Carbon
    {
        $evenMonthOffsets = [11, 10, 8, 7, 5, 4, 3, 2];
        $oddMonthOffsets = [11, 9, 8, 6, 5, 4, 3, 2];

        if ($paymentIndex === 9) {
            $dayOffset = self::LATEST_PAYMENT_DAY_OFFSETS[$studentIndex];

            if ($dayOffset === 0) {
                $todaySixAm = $referenceNow->copy()->startOfDay()->setTime(6, 0);

                return $referenceNow->lt($todaySixAm)
                    ? $referenceNow->copy()->startOfDay()
                    : $todaySixAm;
            }

            return $referenceNow->copy()
                ->subDays($dayOffset)
                ->startOfDay()
                ->setTime(6, 0);
        }

        if ($paymentIndex === 8) {
            return $referenceNow->copy()
                ->subDays(23 + $studentIndex)
                ->setTime(17, 30);
        }

        $monthsAgo = ($studentIndex % 2 === 0)
            ? $evenMonthOffsets[$paymentIndex]
            : $oddMonthOffsets[$paymentIndex];

        return $referenceNow->copy()
            ->subMonthsNoOverflow($monthsAgo)
            ->startOfMonth()
            ->setDay(10 + $studentIndex)
            ->setTime(9 + $paymentIndex, 30);
    }

    /**
     * Create 100 conflict-free schedules (10 per student) matching car transmission, quota, and night-fee rules.
     *
     * @param  list<array{student: Student, packet: Packet, schedule_statuses: list<ScheduleStatus>}>  $seededStudents
     * @param  list<User>  $instructors
     * @param  list<Car>  $manualCars
     * @param  list<Car>  $maticCars
     */
    private function seedSchedules(
        array $seededStudents,
        array $instructors,
        array $manualCars,
        array $maticCars,
        Carbon $referenceNow,
    ): void {
        $today = $referenceNow->copy()->startOfDay();
        $timeSlots = Schedule::TIME_SLOTS;
        $instructorCount = count($instructors);

        /** @var array<string, true> $usedInstructorSlots */
        $usedInstructorSlots = [];
        /** @var array<string, true> $usedCarSlots */
        $usedCarSlots = [];
        /** @var array<string, true> $usedStudentSlots */
        $usedStudentSlots = [];

        foreach ($seededStudents as $studentIndex => $entry) {
            $student = $entry['student'];
            $packet = $entry['packet'];
            $eligibleCars = $packet->car_type === CarType::Manual ? $manualCars : $maticCars;
            $carCount = count($eligibleCars);
            $latestDayOffset = self::LATEST_PAYMENT_DAY_OFFSETS[$studentIndex];
            $latestApprovedPaymentAt = $this->paymentTimestampFor($referenceNow, $studentIndex, 9);
            $scheduleTimestamp = $latestApprovedPaymentAt->gt($referenceNow)
                ? $latestApprovedPaymentAt->copy()
                : $referenceNow->copy();

            foreach ($entry['schedule_statuses'] as $scheduleIndex => $status) {
                $candidateSlots = ($studentIndex === 0 && $scheduleIndex === 0)
                    ? Schedule::NIGHT_TIME_SLOTS
                    : $timeSlots;
                $candidateSlotCount = count($candidateSlots);
                $preferredSlotIndex = ($studentIndex * 5 + $scheduleIndex * 7) % $candidateSlotCount;
                $assigned = false;

                $dayCandidates = $status === ScheduleStatus::OnGoing
                    ? $this->buildDayOffsets(1, 14, $studentIndex * 2 + $scheduleIndex)
                    : $this->buildDayOffsets(-$latestDayOffset, 0, $studentIndex * 3 + $scheduleIndex);

                foreach ($dayCandidates as $dayOffset) {
                    $sessionDate = $today->copy()->addDays($dayOffset)->toDateString();

                    for ($slotAttempt = 0; $slotAttempt < $candidateSlotCount; $slotAttempt++) {
                        $timeSlot = $candidateSlots[($preferredSlotIndex + $slotAttempt) % $candidateSlotCount];
                        $slotKey = $sessionDate.'|'.$timeSlot;
                        $studentKey = $slotKey.'|'.$student->id;

                        if (isset($usedStudentSlots[$studentKey])) {
                            continue;
                        }

                        $selectedCar = null;
                        for ($carOffset = 0; $carOffset < $carCount; $carOffset++) {
                            $candidateCar = $eligibleCars[($studentIndex + $scheduleIndex + $carOffset) % $carCount];
                            if (! isset($usedCarSlots[$slotKey.'|'.$candidateCar->id])) {
                                $selectedCar = $candidateCar;
                                break;
                            }
                        }

                        if ($selectedCar === null) {
                            continue;
                        }

                        $selectedInstructor = null;
                        for ($instructorOffset = 0; $instructorOffset < $instructorCount; $instructorOffset++) {
                            $candidateInstructor = $instructors[($studentIndex * 2 + $scheduleIndex + $instructorOffset) % $instructorCount];
                            if (
                                $candidateInstructor->isAvailableAtBranch($student->branch)
                                && ! isset($usedInstructorSlots[$slotKey.'|'.$candidateInstructor->id])
                            ) {
                                $selectedInstructor = $candidateInstructor;
                                break;
                            }
                        }

                        if ($selectedInstructor === null) {
                            continue;
                        }

                        $usedStudentSlots[$studentKey] = true;
                        $usedCarSlots[$slotKey.'|'.$selectedCar->id] = true;
                        $usedInstructorSlots[$slotKey.'|'.$selectedInstructor->id] = true;

                        $schedule = new Schedule([
                            'branch' => $student->branch,
                            'session_date' => $sessionDate,
                            'time_slot' => $timeSlot,
                            'instructor_id' => $selectedInstructor->id,
                            'student_id' => $student->id,
                            'car_id' => $selectedCar->id,
                            'night_fee' => Schedule::nightFeeForSlot($timeSlot),
                            'status' => $status,
                        ]);
                        $schedule->created_at = $scheduleTimestamp->copy();
                        $schedule->updated_at = $scheduleTimestamp->copy();
                        $schedule->save();

                        $assigned = true;
                        break 2;
                    }
                }

                if (! $assigned) {
                    throw new RuntimeException('Unable to allocate conflict-free schedule slot during seeding.');
                }
            }
        }
    }

    /**
     * Build a deterministic rotated sequence of day offsets within [minDay, maxDay].
     *
     * @return list<int>
     */
    private function buildDayOffsets(int $minDay, int $maxDay, int $rotation): array
    {
        $range = range($minDay, $maxDay);
        $total = count($range);
        $normalizedRotation = $rotation % $total;

        return [
            ...array_slice($range, $normalizedRotation),
            ...array_slice($range, 0, $normalizedRotation),
        ];
    }
}
