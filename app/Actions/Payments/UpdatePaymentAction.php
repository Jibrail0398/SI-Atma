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

class UpdatePaymentAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Payment $payment, array $data): Payment
    {
        return DB::transaction(static function () use ($payment, $data): Payment {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $student = Student::query()->withTrashed()->lockForUpdate()->findOrFail($lockedPayment->student_id);

            $newPacketId = (int) ($data['packet_id'] ?? $lockedPayment->packet_id);
            $newStatus = PaymentStatus::from((string) ($data['status'] ?? $lockedPayment->status->value));
            $newBranch = Branch::from((string) ($data['branch'] ?? $lockedPayment->branch->value));
            $newMethod = PaymentMethod::from((string) ($data['payment_method'] ?? $lockedPayment->payment_method->value));

            $statusChanged = $newStatus !== $lockedPayment->status;
            $packetChanged = $newPacketId !== $lockedPayment->packet_id;

            if ($statusChanged || $packetChanged) {
                $latestPaymentId = Payment::query()
                    ->where('student_id', $student->id)
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->value('id');

                if ($latestPaymentId !== $lockedPayment->id) {
                    throw new DomainActionException('Perubahan status atau paket hanya diizinkan pada pembayaran terakhir milik siswa.');
                }
            }

            $oldPacket = Packet::query()->withTrashed()->findOrFail($lockedPayment->packet_id);
            $newPacket = $packetChanged
                ? Packet::query()->lockForUpdate()->findOrFail($newPacketId)
                : $oldPacket;

            $hasOnGoingSchedules = Schedule::query()
                ->where('student_id', $student->id)
                ->whereIn('status', ScheduleStatus::activeStatuses())
                ->exists();

            if ($lockedPayment->status === PaymentStatus::Approved && $newStatus === PaymentStatus::Rejected) {
                if ($student->remaining_quota < $oldPacket->training_quota || $hasOnGoingSchedules) {
                    throw new DomainActionException('Pembayaran tidak dapat ditolak atau dihapus karena kuota paket sudah digunakan atau sedang terjadwal.');
                }

                $student->update([
                    'remaining_quota' => 0,
                    'status' => StudentStatus::Expired,
                ]);
            } elseif ($lockedPayment->status === PaymentStatus::Rejected && $newStatus === PaymentStatus::Approved) {
                if (! in_array($student->status, [StudentStatus::Complete, StudentStatus::Expired], true) || $student->remaining_quota > 0 || $hasOnGoingSchedules) {
                    throw new DomainActionException('Pembayaran tidak dapat disetujui karena siswa masih memiliki kuota atau paket aktif.');
                }

                $student->update([
                    'packet_id' => $newPacket->id,
                    'branch' => $newBranch,
                    'remaining_quota' => $newPacket->training_quota,
                    'status' => StudentStatus::Active,
                ]);
            } elseif ($packetChanged && $newStatus === PaymentStatus::Approved) {
                if ($student->remaining_quota < $oldPacket->training_quota || $hasOnGoingSchedules) {
                    throw new DomainActionException('Paket pada pembayaran tidak dapat diganti karena kuota sudah digunakan atau sedang terjadwal.');
                }

                $student->update([
                    'packet_id' => $newPacket->id,
                    'branch' => $newBranch,
                    'remaining_quota' => $newPacket->training_quota,
                    'status' => StudentStatus::Active,
                ]);
            }

            $updatePayload = [
                'packet_id' => $newPacket->id,
                'branch' => $newBranch,
                'amount' => $packetChanged ? $newPacket->price : $lockedPayment->amount,
                'payment_method' => $newMethod,
                'status' => $newStatus,
            ];

            if (array_key_exists('payment_evidence', $data)) {
                $updatePayload['payment_evidence'] = $data['payment_evidence'];
            }

            $lockedPayment->update($updatePayload);

            return $lockedPayment->fresh(['student', 'packet']);
        });
    }
}
