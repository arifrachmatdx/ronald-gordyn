<?php

use App\Models\FinishedGoodRestock;
use App\Models\FinishedGoodRestockReport;
use App\Support\FinishedGoodRestockReportCodeGenerator;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        FinishedGoodRestock::query()
            ->where('status', FinishedGoodRestock::STATUS_IN_PROGRESS)
            ->where('work_status', FinishedGoodRestock::WORK_READY)
            ->whereDoesntHave('restockReports', function ($query): void {
                $query->where('type', FinishedGoodRestockReport::TYPE_COMPLETION)
                    ->where('status', FinishedGoodRestockReport::STATUS_PENDING);
            })
            ->each(function (FinishedGoodRestock $restock): void {
                FinishedGoodRestockReport::query()->create([
                    'code' => FinishedGoodRestockReportCodeGenerator::generate(),
                    'type' => FinishedGoodRestockReport::TYPE_COMPLETION,
                    'finished_good_restock_id' => $restock->id,
                    'recommended_quantity' => (int) $restock->quantity_needed,
                    'quantity' => (int) $restock->quantity_needed,
                    'unit_selling_price' => $restock->unit_selling_price,
                    'status' => FinishedGoodRestockReport::STATUS_PENDING,
                    'notes' => 'Laporan dibuat otomatis dari status Siap Produksi.',
                    'submitted_by' => $restock->confirmed_by,
                ]);
            });
    }

    public function down(): void
    {
        // No rollback for data backfill.
    }
};
