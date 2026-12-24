<?php

namespace App\Support;

use App\Models\FinishedGoodRestock;
use App\Models\FinishedGoodRestockReport;
use App\Support\FinishedGoodRestockReportCodeGenerator;
use App\Support\PanelAccess;
use App\Support\RoleNotifier;
use Illuminate\Validation\ValidationException;

class FinishedGoodRestockWorkflow
{
    /**
     * Memastikan hanya pengguna bagian produksi yang dapat mengelola pengerjaan restock.
     */
    protected static function ensureBagianProduksi(): void
    {
        if (! PanelAccess::isBagianProduksi()) {
            throw ValidationException::withMessages([
                'restock' => 'Hanya bagian produksi yang dapat mengelola pengerjaan restock.',
            ]);
        }
    }

    /**
     * Mengonfirmasi penerimaan tugas restock oleh bagian produksi.
     */
    public static function confirm(FinishedGoodRestock $restock, int $confirmedBy): void
    {
        static::ensureBagianProduksi();
        if (! $restock->canConfirmWarehouse()) {
            throw ValidationException::withMessages([
                'restock' => 'Restock tidak dapat dikonfirmasi.',
            ]);
        }

        $restock->update([
            'work_status' => $restock->work_status ?? FinishedGoodRestock::WORK_QUEUED,
            'confirmed_by' => $confirmedBy,
            'confirmed_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    /**
     * Memulai pengerjaan restock dan mengatur status ke tahap pemotongan.
     */
    public static function startWork(FinishedGoodRestock $restock): void
    {
        static::ensureBagianProduksi();

        if (! $restock->canStartWork()) {
            throw ValidationException::withMessages([
                'restock' => 'Pengerjaan restock belum dapat dimulai.',
            ]);
        }

        $restock->update([
            'status' => FinishedGoodRestock::STATUS_IN_PROGRESS,
            'work_status' => FinishedGoodRestock::WORK_CUTTING,
            'processed_at' => now(),
        ]);
    }

    /**
     * Memperbarui status pengerjaan restock dan otomatis mengajukan laporan penyelesaian jika siap.
     */
    public static function updateWorkStatus(FinishedGoodRestock $restock, string $workStatus, ?string $workNotes = null): void
    {
        static::ensureBagianProduksi();

        if (! $restock->canUpdateWorkStatus()) {
            throw ValidationException::withMessages([
                'restock' => 'Status pengerjaan tidak dapat diperbarui.',
            ]);
        }

        if (! array_key_exists($workStatus, FinishedGoodRestock::workStatusOptions())) {
            throw ValidationException::withMessages([
                'work_status' => 'Status pengerjaan tidak valid.',
            ]);
        }

        $restock->update([
            'work_status' => $workStatus,
            'work_notes' => $workNotes ?? $restock->work_notes,
        ]);

        if ($workStatus === FinishedGoodRestock::WORK_READY && $restock->fresh()->canSubmitCompletionReport()) {
            self::submitCompletionReport($restock->fresh());

            $productName = $restock->finishedGoodStock?->product_name ?? 'Barang jadi';

            RoleNotifier::toPegawai(
                'Hasil restock siap diterima',
                "{$productName} ({$restock->code}) sudah selesai. Silakan terima untuk menambah stok.",
            );
        }
    }

    /**
     * Mengajukan laporan penyelesaian hasil pengerjaan restock Bagian Produksi untuk disetujui.
     */
    public static function submitCompletionReport(FinishedGoodRestock $restock, ?int $submittedBy = null, ?string $notes = null): FinishedGoodRestockReport
    {
        static::ensureBagianProduksi();

        if (! $restock->canSubmitCompletionReport()) {
            throw ValidationException::withMessages([
                'restock' => 'Laporan hasil Bagian Produksi tidak dapat dikirim.',
            ]);
        }

        $submittedBy ??= auth()->id();

        return FinishedGoodRestockReport::query()->create([
            'code' => FinishedGoodRestockReportCodeGenerator::generate(),
            'type' => FinishedGoodRestockReport::TYPE_COMPLETION,
            'finished_good_restock_id' => $restock->id,
            'recommended_quantity' => (int) $restock->quantity_needed,
            'quantity' => (int) $restock->quantity_needed,
            'unit_selling_price' => $restock->unit_selling_price,
            'status' => FinishedGoodRestockReport::STATUS_PENDING,
            'notes' => $notes,
            'submitted_by' => $submittedBy,
        ]);
    }
}
