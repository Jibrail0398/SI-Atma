<?php

namespace App\Actions\Payments;

use App\Enums\PaymentStatus;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Exceptions\DomainActionException;
use App\Models\Packet;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class DeletePaymentAction
{
    public function execute(Payment $payment): void
    {
        DB::transaction(static function () use ($payment): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $student = Student::query()->withTrashed()->lockForUpdate()->findOrFail($lockedPayment->student_id);

            $latestPaymentId = Payment::query()
                ->where('student_id', $student->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->value('id');

            if ($latestPaymentId !== $lockedPayment->id) {
                throw new DomainActionException('Hanya pembayaran terakhir milik siswa yang dapat dihapus.');
            }

            if ($lockedPayment->status === PaymentStatus::Approved) {
                $packet = Packet::query()->withTrashed()->findOrFail($lockedPayment->packet_id);
                $hasOnGoingSchedules = Schedule::query()
                    ->where('student_id', $student->id)
                    ->whereIn('status', ScheduleStatus::activeStatuses())
                    ->exists();

                if ($student->remaining_quota < $packet->training_quota || $hasOnGoingSchedules) {
                    throw new DomainActionException('Pembayaran tidak dapat ditolak atau dihapus karena kuota paket sudah digunakan atau sedang terjadwal.');
                }

                $student->update([
                    'remaining_quota' => 0,
                    'status' => StudentStatus::Expired,
                ]);
            }

            $lockedPayment->delete();
        });
    }
}
