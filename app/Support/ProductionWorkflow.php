<?php

namespace App\Support;

use App\Models\Production;
use App\Models\ProductionReport;
use App\Support\ProductionReportCodeGenerator;
use App\Support\PanelAccess;
use App\Support\RoleNotifier;
use Illuminate\Validation\ValidationException;

class ProductionWorkflow
{
    /**
     * Memastikan hanya pengguna bagian produksi yang dapat mengakses alur pengerjaan.
     */
    protected static function ensureBagianProduksi(): void
    {
        if (! PanelAccess::isBagianProduksi()) {
            throw ValidationException::withMessages([
                'production' => 'Hanya bagian produksi yang dapat mengelola pengerjaan produksi.',
            ]);
        }
    }

    /**
     * Mengonfirmasi penerimaan tugas produksi oleh bagian produksi.
     */
    public static function confirm(Production $production, int $confirmedBy): void
    {
        static::ensureBagianProduksi();

        if (! $production->canConfirmWarehouse()) {
            throw ValidationException::withMessages([
                'production' => 'Produksi tidak dapat dikonfirmasi.',
            ]);
        }

        $production->update([
            'work_status' => $production->work_status ?? Production::WORK_QUEUED,
            'confirmed_by' => $confirmedBy,
            'confirmed_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    /**
     * Memulai pengerjaan produksi dan mengatur status ke tahap pemotongan.
     */
    public static function startWork(Production $production): void
    {
        static::ensureBagianProduksi();

        if (! $production->canStartWork()) {
            throw ValidationException::withMessages([
                'production' => 'Pengerjaan produksi belum dapat dimulai.',
            ]);
        }

        $production->update([
            'status' => Production::STATUS_IN_PROGRESS,
            'work_status' => Production::WORK_CUTTING,
            'processed_at' => now(),
        ]);
    }

    /**
     * Memperbarui status pengerjaan produksi dan otomatis mengajukan laporan penyelesaian jika siap.
     */
    public static function updateWorkStatus(Production $production, string $workStatus, ?string $workNotes = null): void
    {
        static::ensureBagianProduksi();

        if (! $production->canUpdateWorkStatus()) {
            throw ValidationException::withMessages([
                'production' => 'Status pengerjaan tidak dapat diperbarui.',
            ]);
        }

        if (! array_key_exists($workStatus, Production::workStatusOptions())) {
            throw ValidationException::withMessages([
                'work_status' => 'Status pengerjaan tidak valid.',
            ]);
        }

        $production->update([
            'work_status' => $workStatus,
            'work_notes' => $workNotes ?? $production->work_notes,
        ]);

        if ($workStatus === Production::WORK_READY && $production->fresh()->canSubmitCompletionReport()) {
            self::submitCompletionReport($production->fresh());

            RoleNotifier::toPegawai(
                'Hasil produksi siap diterima',
                "{$production->product_name} ({$production->code}) sudah selesai. Silakan terima untuk menambah stok.",
            );
        }
    }

    /**
     * Mengajukan laporan penyelesaian hasil pengerjaan Bagian Produksi untuk disetujui.
     */
    public static function submitCompletionReport(Production $production, ?int $submittedBy = null, ?string $notes = null): ProductionReport
    {
        static::ensureBagianProduksi();

        if (! $production->canSubmitCompletionReport()) {
            throw ValidationException::withMessages([
                'production' => 'Laporan hasil Bagian Produksi tidak dapat dikirim.',
            ]);
        }

        $submittedBy ??= auth()->id();

        return ProductionReport::query()->create([
            'code' => ProductionReportCodeGenerator::generate(),
            'type' => ProductionReport::TYPE_COMPLETION,
            'production_id' => $production->id,
            'status' => ProductionReport::STATUS_PENDING,
            'notes' => $notes,
            'submitted_by' => $submittedBy,
        ]);
    }
}
