<?php

namespace App\Actions\Dashboard;

use App\Enums\ScheduleStatus;
use App\Models\Payment;
use App\Models\Schedule;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportDashboardXlsxAction
{
    /**
     * @param  array<string, mixed>  $metrics
     */
    public function execute(array $metrics): BinaryFileResponse
    {
        $filters = $metrics['filters'];
        $periodSlug = Str::slug((string) $filters['period']);
        $branchSlug = Str::slug((string) $filters['branch']);
        $dateSlug = now()->format('Ymd-His');
        $fileName = "laporan-atma-stir-{$periodSlug}-{$branchSlug}-{$dateSlug}.xlsx";

        $tempPath = storage_path('app/private/exports');
        if (! is_dir($tempPath)) {
            mkdir($tempPath, 0755, true);
        }

        $fullPath = "{$tempPath}/{$fileName}";

        $writer = new Writer;
        $writer->openToFile($fullPath);

        // Sheet 1: Ringkasan
        $sheet1 = $writer->getCurrentSheet();
        $sheet1->setName('Ringkasan');

        $writer->addRow(Row::fromValues(['Laporan Statistik Atma Stir (SI-Atma)']));
        $writer->addRow(Row::fromValues(['Periode', (string) $filters['period_label']]));
        $writer->addRow(Row::fromValues(['Cabang', (string) $filters['branch']]));
        $writer->addRow(Row::fromValues(['Diekspor Pada', now()->format('d M Y, H:i').' WIB']));
        $writer->addRow(Row::fromValues([]));

        $writer->addRow(Row::fromValues(['Metrik', 'Nilai']));
        $writer->addRow(Row::fromValues(['Pendapatan Paket (Rp)', (int) $metrics['revenue']['package']]));
        $writer->addRow(Row::fromValues(['Pendapatan Biaya Malam (Rp)', (int) $metrics['revenue']['night_fee']]));
        $writer->addRow(Row::fromValues(['Total Uang Masuk (Rp)', (int) $metrics['revenue']['total']]));
        $writer->addRow(Row::fromValues(['Pembayaran Disetujui', (int) $metrics['revenue']['approved_payments_count']]));
        $writer->addRow(Row::fromValues(['Pembayaran Ditolak', (int) $metrics['revenue']['rejected_payments_count']]));
        $writer->addRow(Row::fromValues(['Siswa Baru (Periode Ini)', (int) $metrics['students']['new_in_period']]));
        $writer->addRow(Row::fromValues(['Total Siswa Aktif', (int) $metrics['students']['active']]));
        $writer->addRow(Row::fromValues(['Total Siswa Selesai', (int) $metrics['students']['complete']]));
        $writer->addRow(Row::fromValues(['Total Siswa Kedaluwarsa', (int) $metrics['students']['expired']]));
        $writer->addRow(Row::fromValues(['Total Sesi Terjadwal', (int) $metrics['schedules']['total']]));
        $writer->addRow(Row::fromValues(['Sesi Selesai', (int) $metrics['schedules']['complete']]));
        $writer->addRow(Row::fromValues(['Sesi Belum Mulai', (int) ($metrics['schedules']['not_started'] ?? 0)]));
        $writer->addRow(Row::fromValues(['Sesi Sedang Berlangsung', (int) $metrics['schedules']['on_going']]));
        $writer->addRow(Row::fromValues(['Sesi Dibatalkan', (int) $metrics['schedules']['cancelled']]));
        $writer->addRow(Row::fromValues(['Sesi Malam Selesai (+Rp 5.000)', (int) $metrics['schedules']['night_sessions']]));

        // Sheet 2: Pembayaran Paket
        $sheet2 = $writer->addNewSheetAndMakeItCurrent();
        $sheet2->setName('Pembayaran Paket');
        $writer->addRow(Row::fromValues([
            'UUID Transaksi',
            'Tanggal Dibuat',
            'Cabang',
            'Nama Siswa',
            'Nama Paket',
            'Transmisi',
            'Metode Bayar',
            'Status',
            'Nominal (Rp)',
        ]));

        /** @var Collection<int, Payment> $payments */
        $payments = $metrics['payments_collection'];
        foreach ($payments as $payment) {
            $writer->addRow(Row::fromValues([
                $payment->id,
                $payment->created_at->format('d M Y, H:i').' WIB',
                $payment->branch->label(),
                $payment->student?->name ?? '-',
                $payment->packet?->name ?? '-',
                $payment->packet?->car_type?->label() ?? '-',
                $payment->payment_method->label(),
                $payment->status->label(),
                (int) $payment->amount,
            ]));
        }

        // Sheet 3: Jadwal & Biaya Malam
        $sheet3 = $writer->addNewSheetAndMakeItCurrent();
        $sheet3->setName('Jadwal & Biaya Malam');
        $writer->addRow(Row::fromValues([
            'Tanggal Sesi',
            'Slot Jam',
            'Cabang',
            'Nama Siswa',
            'Instruktur',
            'Mobil & Plat Nomor',
            'Status Sesi',
            'Biaya Malam Terhitung (Rp)',
        ]));

        /** @var Collection<int, Schedule> $schedules */
        $schedules = $metrics['schedules_collection'];
        foreach ($schedules as $schedule) {
            $countedNightFee = $schedule->status === ScheduleStatus::Complete ? (int) $schedule->night_fee : 0;
            $carLabel = $schedule->car
                ? "{$schedule->car->brand} ({$schedule->car->license_plate})"
                : '-';

            $writer->addRow(Row::fromValues([
                $schedule->session_date->format('d M Y'),
                $schedule->time_slot,
                $schedule->branch->label(),
                $schedule->student?->name ?? '-',
                $schedule->instructor?->name ?? '-',
                $carLabel,
                $schedule->status->label(),
                $countedNightFee,
            ]));
        }

        $writer->close();

        return response()->download($fullPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
