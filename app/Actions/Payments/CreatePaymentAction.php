<?php

namespace App\Actions\Payments;

use App\Enums\Branch;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Exceptions\DomainActionException;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class CreatePaymentAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Payment
    {
        return DB::transaction(static function () use ($data): Payment {
            $packet = Packet::query()->lockForUpdate()->findOrFail((int) $data['packet_id']);
            $status = PaymentStatus::from((string) ($data['status'] ?? PaymentStatus::Approved->value));
            $paymentMethod = PaymentMethod::from((string) $data['payment_method']);
            $branch = Branch::from((string) $data['branch']);
            $mode = (string) ($data['student_mode'] ?? 'new');

            if ($mode === 'existing') {
                $student = Student::query()->lockForUpdate()->findOrFail((int) $data['student_id']);

                if (! in_array($student->status, [StudentStatus::Complete, StudentStatus::Expired], true)) {
                    throw new DomainActionException('Siswa lama hanya dapat menambah paket apabila status paket sebelumnya sudah Selesai atau Kedaluwarsa.');
                }

                $hasOnGoingSchedules = Schedule::query()
                    ->where('student_id', $student->id)
                    ->where('status', ScheduleStatus::OnGoing)
                    ->exists();

                if ($hasOnGoingSchedules) {
                    throw new DomainActionException('Siswa masih memiliki jadwal berstatus Berlangsung. Selesaikan atau batalkan jadwal tersebut sebelum menambah paket.');
                }

                $payment = Payment::query()->create([
                    'student_id' => $student->id,
                    'packet_id' => $packet->id,
                    'branch' => $branch,
                    'amount' => $packet->price,
                    'payment_method' => $paymentMethod,
                    'payment_evidence' => $data['payment_evidence'] ?? null,
                    'status' => $status,
                ]);

                if ($status === PaymentStatus::Approved) {
                    $student->update([
                        'packet_id' => $packet->id,
                        'branch' => $branch,
                        'remaining_quota' => $packet->training_quota,
                        'status' => StudentStatus::Active,
                    ]);
                }

                return $payment;
            }

            $student = Student::query()->create([
                'name' => (string) $data['student_name'],
                'phone' => (string) $data['student_phone'],
                'address' => (string) $data['student_address'],
                'branch' => $branch,
                'packet_id' => $packet->id,
                'remaining_quota' => $status === PaymentStatus::Approved ? $packet->training_quota : 0,
                'status' => $status === PaymentStatus::Approved ? StudentStatus::Active : StudentStatus::Expired,
            ]);

            return Payment::query()->create([
                'student_id' => $student->id,
                'packet_id' => $packet->id,
                'branch' => $branch,
                'amount' => $packet->price,
                'payment_method' => $paymentMethod,
                'payment_evidence' => $data['payment_evidence'] ?? null,
                'status' => $status,
            ]);
        });
    }
}
