<?php

namespace App\Support;

use App\Models\CustomerOrder;
use App\Models\CustomOrderReport;
use App\Support\RoleNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomOrderWorkflow
{
    /**
     * Mengajukan laporan pesanan custom ke bagian produksi untuk diproses.
     */
    public static function submitReport(CustomerOrder $order, ?int $submittedBy, ?string $notes = null): CustomOrderReport
    {
        if (! $order->isCustom()) {
            throw ValidationException::withMessages([
                'order' => 'Hanya pesanan custom yang dapat dilaporkan ke bagian produksi.',
            ]);
        }

        if ($order->status !== CustomerOrder::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan ini tidak dapat dilaporkan.',
            ]);
        }

        if ($order->hasActiveCustomReport()) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan custom ini sudah memiliki laporan aktif.',
            ]);
        }

        return DB::transaction(function () use ($order, $submittedBy, $notes): CustomOrderReport {
            $existing = CustomOrderReport::query()
                ->where('customer_order_id', $order->id)
                ->where('status', CustomOrderReport::STATUS_REJECTED)
                ->first();

            if ($existing) {
                $existing->update([
                    'code' => CustomOrderReportCodeGenerator::generate(),
                    'status' => CustomOrderReport::STATUS_PENDING,
                    'work_status' => null,
                    'notes' => $notes,
                    'work_notes' => null,
                    'rejection_reason' => null,
                    'submitted_by' => $submittedBy,
                    'confirmed_by' => null,
                    'confirmed_at' => null,
                    'completed_at' => null,
                ]);

                $report = $existing->fresh();

                ActivityLogger::log(
                    ActivityLogger::CUSTOM_REPORT_SUBMITTED,
                    "Mengajukan ulang laporan custom {$report->code} untuk pesanan {$order->code}.",
                    $order,
                    $report,
                    [],
                    $submittedBy,
                );

                return $report;
            }

            $report = CustomOrderReport::query()->create([
                'code' => CustomOrderReportCodeGenerator::generate(),
                'customer_order_id' => $order->id,
                'status' => CustomOrderReport::STATUS_PENDING,
                'notes' => $notes,
                'submitted_by' => $submittedBy,
            ]);

            ActivityLogger::log(
                ActivityLogger::CUSTOM_REPORT_SUBMITTED,
                "Mengajukan laporan custom {$report->code} untuk pesanan {$order->code}.",
                $order,
                $report,
                [],
                $submittedBy,
            );

            return $report;
        });
    }

    /**
     * Mengonfirmasi laporan pesanan custom dan mengubah status pesanan menjadi dikonfirmasi.
     */
    public static function confirm(CustomOrderReport $report, int $confirmedBy): void
    {
        if (! $report->canConfirm()) {
            throw ValidationException::withMessages([
                'report' => 'Laporan tidak dapat dikonfirmasi.',
            ]);
        }

        DB::transaction(function () use ($report, $confirmedBy): void {
            $report->update([
                'status' => CustomOrderReport::STATUS_CONFIRMED,
                'work_status' => CustomOrderReport::WORK_QUEUED,
                'confirmed_by' => $confirmedBy,
                'confirmed_at' => now(),
                'rejection_reason' => null,
            ]);

            $report->customerOrder?->update([
                'status' => CustomerOrder::STATUS_CONFIRMED,
            ]);

            ActivityLogger::log(
                ActivityLogger::CUSTOM_REPORT_CONFIRMED,
                "Mengonfirmasi laporan custom {$report->code}"
                    . ($report->customerOrder ? " (pesanan {$report->customerOrder->code})" : '') . '.',
                $report->customerOrder,
                $report,
                [],
                $confirmedBy,
            );
        });
    }

    /**
     * Menolak laporan pesanan custom dengan alasan penolakan.
     */
    public static function reject(CustomOrderReport $report, int $reviewedBy, string $reason): void
    {
        if (! $report->isPending()) {
            throw ValidationException::withMessages([
                'report' => 'Laporan tidak dapat ditolak.',
            ]);
        }

        DB::transaction(function () use ($report, $reviewedBy, $reason): void {
            $report->update([
                'status' => CustomOrderReport::STATUS_REJECTED,
                'work_status' => null,
                'rejection_reason' => $reason,
                'confirmed_by' => $reviewedBy,
                'confirmed_at' => now(),
            ]);

            ActivityLogger::log(
                ActivityLogger::CUSTOM_REPORT_REJECTED,
                "Menolak laporan custom {$report->code}"
                    . ($report->customerOrder ? " (pesanan {$report->customerOrder->code})" : '')
                    . ": {$reason}",
                $report->customerOrder,
                $report,
                ['reason' => $reason],
                $reviewedBy,
            );
        });
    }

    /**
     * Memulai pengerjaan pesanan custom dan mengatur status ke tahap pemotongan.
     */
    public static function startWork(CustomOrderReport $report): void
    {
        if (! $report->canStartWork()) {
            throw ValidationException::withMessages([
                'report' => 'Pengerjaan belum dapat dimulai.',
            ]);
        }

        $report->update([
            'status' => CustomOrderReport::STATUS_IN_PROGRESS,
            'work_status' => CustomOrderReport::WORK_CUTTING,
        ]);

        ActivityLogger::log(
            ActivityLogger::CUSTOM_REPORT_STARTED,
            "Memulai pengerjaan laporan custom {$report->code}"
                . ($report->customerOrder ? " (pesanan {$report->customerOrder->code})" : '') . '.',
            $report->customerOrder,
            $report,
        );
    }

    /**
     * Memperbarui status pengerjaan pesanan custom di bagian produksi.
     */
    public static function updateWorkStatus(CustomOrderReport $report, string $workStatus, ?string $workNotes = null): void
    {
        if (! $report->canUpdateWorkStatus()) {
            throw ValidationException::withMessages([
                'report' => 'Status pengerjaan tidak dapat diperbarui.',
            ]);
        }

        if (! array_key_exists($workStatus, CustomOrderReport::workStatusOptions())) {
            throw ValidationException::withMessages([
                'work_status' => 'Status pengerjaan tidak valid.',
            ]);
        }

        $report->update([
            'work_status' => $workStatus,
            'work_notes' => $workNotes ?? $report->work_notes,
        ]);

        $workLabel = CustomOrderReport::workStatusOptions()[$workStatus] ?? $workStatus;

        ActivityLogger::log(
            ActivityLogger::CUSTOM_REPORT_WORK_UPDATED,
            "Mengubah status pengerjaan {$report->code} menjadi {$workLabel}"
                . ($report->customerOrder ? " (pesanan {$report->customerOrder->code})" : '') . '.',
            $report->customerOrder,
            $report,
            ['work_status' => $workStatus],
        );

        if ($workStatus === CustomOrderReport::WORK_READY) {
            $order = $report->customerOrder;
            $productName = $order?->product_name ?? 'Pesanan custom';
            $orderCode = $order?->code ?? $report->code;

            RoleNotifier::toPegawai(
                'Pesanan custom siap diterima',
                "{$productName} ({$orderCode}) sudah selesai. Silakan terima dan hubungi pelanggan.",
            );
        }
    }

    /**
     * Menyelesaikan pengerjaan pesanan custom dan memicu penyelesaian pesanan pelanggan.
     */
    public static function complete(CustomOrderReport $report): void
    {
        if (! $report->canComplete()) {
            throw ValidationException::withMessages([
                'report' => 'Pesanan belum siap diterima. Set status pengerjaan ke "Selesai (Menunggu Pegawai)" terlebih dahulu.',
            ]);
        }

        DB::transaction(function () use ($report): void {
            $report->update([
                'status' => CustomOrderReport::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            ActivityLogger::log(
                ActivityLogger::CUSTOM_REPORT_COMPLETED,
                "Menerima hasil laporan custom {$report->code}"
                    . ($report->customerOrder ? " (pesanan {$report->customerOrder->code})" : '') . '.',
                $report->customerOrder,
                $report,
            );

            if ($report->customerOrder) {
                CustomerOrderFlow::complete($report->customerOrder);
            }
        });
    }
}
