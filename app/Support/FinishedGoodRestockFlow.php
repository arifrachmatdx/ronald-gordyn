<?php

namespace App\Support;

use App\Models\FinishedGoodRestock;
use App\Models\FinishedGoodRestockReport;
use App\Models\FinishedGoodStock;
use App\Models\Production;
use Illuminate\Support\Facades\DB;

class FinishedGoodRestockFlow
{
    /**
     * Menyetujui laporan restock, baik permintaan awal maupun laporan penyelesaian.
     */
    public static function approveReport(FinishedGoodRestockReport $report, ?int $reviewedBy): void
    {
        if ($report->isCompletion()) {
            self::approveCompletionReport($report, $reviewedBy);

            return;
        }

        self::approveRequestReport($report, $reviewedBy);
    }

    /**
     * Menolak laporan restock barang jadi dengan alasan penolakan.
     */
    public static function rejectReport(FinishedGoodRestockReport $report, ?int $reviewedBy, string $reason): void
    {
        if ($report->isCompletion()) {
            self::rejectCompletionReport($report, $reviewedBy, $reason);

            return;
        }

        self::rejectRequestReport($report, $reviewedBy, $reason);
    }

    /**
     * Menyetujui laporan permintaan restock dan memvalidasi ketersediaan bahan.
     */
    public static function approveRequestReport(FinishedGoodRestockReport $report, ?int $reviewedBy): void
    {
        $restock = $report->finishedGoodRestock;

        if (! $restock || ! $report->isPending()) {
            return;
        }

        FinishedGoodRestockMaterialFlow::validateAvailability($restock, (int) $report->quantity);

        $report->update([
            'status' => FinishedGoodRestockReport::STATUS_APPROVED,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $report->finishedGoodRestock?->update([
            'quantity_needed' => $report->quantity,
            'unit_selling_price' => $report->unit_selling_price,
            'status' => FinishedGoodRestock::STATUS_APPROVED,
            'work_status' => FinishedGoodRestock::WORK_QUEUED,
            'work_notes' => null,
            'confirmed_by' => null,
            'confirmed_at' => null,
            'rejection_reason' => null,
        ]);

        ActivityLogger::logRestock(
            ActivityLogger::RESTOCK_APPROVED,
            $report,
            "Pengajuan restock {$report->code} disetujui.",
            [],
            $reviewedBy,
        );
    }

    /**
     * Menyetujui laporan penyelesaian restock, mengurangi stok bahan, dan menambah stok barang jadi.
     */
    public static function approveCompletionReport(FinishedGoodRestockReport $report, ?int $reviewedBy): void
    {
        $restock = $report->finishedGoodRestock;

        if (! $restock) {
            return;
        }

        DB::transaction(function () use ($report, $restock, $reviewedBy): void {
            $report->update([
                'status' => FinishedGoodRestockReport::STATUS_APPROVED,
                'reviewed_by' => $reviewedBy,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            FinishedGoodRestockMaterialFlow::consume($restock, (int) $report->quantity, $reviewedBy);

            $stock = $restock->finishedGoodStock;
            $quantity = (int) $report->quantity;

            if ($stock) {
                $stock->increment('stock', $quantity);

                if ((float) $report->unit_selling_price > 0) {
                    $stock->update(['unit_selling_price' => $report->unit_selling_price]);
                }
            }

            $restock->update([
                'status' => FinishedGoodRestock::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);
        });

        ActivityLogger::logRestock(
            ActivityLogger::RESTOCK_COMPLETED,
            $report->fresh() ?? $report,
            "Hasil restock {$report->code} diterima.",
            [],
            $reviewedBy,
        );

        FinishedGoodRestockSync::cancelResolvedRestocks();
    }

    /**
     * Menolak laporan permintaan restock dan mencatat alasan penolakan.
     */
    public static function rejectRequestReport(FinishedGoodRestockReport $report, ?int $reviewedBy, string $reason): void
    {
        $report->update([
            'status' => FinishedGoodRestockReport::STATUS_REJECTED,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $restock = $report->finishedGoodRestock;

        if ($restock && $restock->status === FinishedGoodRestock::STATUS_PENDING) {
            $restock->update([
                'work_status' => null,
                'work_notes' => null,
                'confirmed_by' => null,
                'confirmed_at' => null,
                'unit_selling_price' => null,
                'rejection_reason' => $reason,
            ]);
        }

        ActivityLogger::logRestock(
            ActivityLogger::RESTOCK_REJECTED,
            $report,
            "Pengajuan restock {$report->code} ditolak: {$reason}",
            ['reason' => $reason],
            $reviewedBy,
        );
    }

    /**
     * Menolak laporan penyelesaian restock tanpa mengubah stok.
     */
    public static function rejectCompletionReport(FinishedGoodRestockReport $report, ?int $reviewedBy, string $reason): void
    {
        $report->update([
            'status' => FinishedGoodRestockReport::STATUS_REJECTED,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        ActivityLogger::logRestock(
            ActivityLogger::RESTOCK_REJECTED,
            $report,
            "Laporan hasil restock {$report->code} ditolak: {$reason}",
            ['reason' => $reason, 'type' => 'completion'],
            $reviewedBy,
        );
    }

    /**
     * Menghubungkan restock dengan produksi yang sedang berjalan.
     */
    public static function linkProduction(FinishedGoodRestock $restock, Production $production): void
    {
        if (! $restock->canStartProduction()) {
            return;
        }

        $restock->update([
            'production_id' => $production->id,
            'status' => FinishedGoodRestock::STATUS_PROCESSING,
            'processed_at' => now(),
        ]);
    }

    /**
     * Menerima hasil produksi ke stok barang jadi dan menyelesaikan restock terkait.
     */
    public static function receiveFromProduction(Production $production): void
    {
        $stock = self::resolveFinishedGoodStock($production);

        $stock->increment('stock', (int) $production->quantity);

        if ((float) $production->unit_selling_price > 0) {
            $stock->update(['unit_selling_price' => $production->unit_selling_price]);
        }

        if ($production->finished_good_restock_id) {
            FinishedGoodRestock::query()
                ->whereKey($production->finished_good_restock_id)
                ->where('status', FinishedGoodRestock::STATUS_PROCESSING)
                ->update([
                    'status' => FinishedGoodRestock::STATUS_COMPLETED,
                    'completed_at' => now(),
                ]);
        }

        FinishedGoodRestockSync::cancelResolvedRestocks();
    }

    /**
     * Menemukan atau membuat stok barang jadi berdasarkan data produksi.
     */
    public static function resolveFinishedGoodStock(Production $production): FinishedGoodStock
    {
        if ($production->finished_good_stock_id) {
            $stock = FinishedGoodStock::query()->find($production->finished_good_stock_id);

            if ($stock) {
                return $stock;
            }
        }

        return FinishedGoodStock::query()->firstOrCreate(
            ['product_name' => $production->product_name],
            [
                'stock' => 0,
                'minimum_stock' => 0,
                'unit_selling_price' => $production->unit_selling_price,
            ],
        );
    }
}
