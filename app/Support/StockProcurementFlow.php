<?php

namespace App\Support;

use App\Models\ProcurementReport;
use App\Models\StockProcurement;

class StockProcurementFlow
{
    /**
     * Menyetujui laporan pengadaan dan memperbarui data procurement terkait.
     */
    public static function approveReport(ProcurementReport $report, ?int $reviewedBy): void
    {
        $report->update([
            'status' => ProcurementReport::STATUS_APPROVED,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'rejection_reason' => null,
        ]);

        $report->stockProcurement?->update([
            'supplier_id' => $report->supplier_id,
            'quantity_needed' => $report->quantity,
            'purchase_price' => $report->purchase_price,
            'status' => StockProcurement::STATUS_APPROVED,
            'rejection_reason' => null,
        ]);
    }

    /**
     * Menolak laporan pengadaan dan mengembalikan status procurement ke menunggu.
     */
    public static function rejectReport(ProcurementReport $report, ?int $reviewedBy, string $reason): void
    {
        $report->update([
            'status' => ProcurementReport::STATUS_REJECTED,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $report->stockProcurement?->update([
            'status' => StockProcurement::STATUS_PENDING,
            'supplier_id' => null,
            'purchase_price' => null,
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Menandai procurement sebagai sudah dipesan ke supplier.
     */
    public static function markAsOrdered(ProcurementReport $report): void
    {
        $procurement = $report->stockProcurement;

        if (! $procurement) {
            return;
        }

        $procurement->update([
            'status' => StockProcurement::STATUS_PROCESSING,
            'processed_at' => now(),
        ]);
    }

    /**
     * Menandai barang diterima dan menambahkan jumlah ke stok bahan.
     */
    public static function markAsReceived(StockProcurement $procurement): void
    {
        if ($procurement->status !== StockProcurement::STATUS_PROCESSING) {
            return;
        }

        $procurement->update([
            'status' => StockProcurement::STATUS_RECEIVED,
            'received_at' => now(),
        ]);

        if ($procurement->materialStock) {
            $procurement->materialStock->increment('stock', $procurement->quantity_needed);
        }
    }

    /**
     * Mengecek apakah laporan pengadaan sudah disetujui dan siap dikirim via WhatsApp.
     */
    public static function canSendWhatsApp(ProcurementReport $report): bool
    {
        if (! $report->isApproved()) {
            return false;
        }

        $procurement = $report->stockProcurement;

        return $procurement?->status === StockProcurement::STATUS_APPROVED;
    }
}
