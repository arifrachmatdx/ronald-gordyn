<?php

use App\Models\Production;
use App\Models\ProductionReport;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Production::query()
            ->where('status', Production::STATUS_PROCESSING)
            ->update([
                'status' => Production::STATUS_APPROVED,
                'work_status' => Production::WORK_QUEUED,
            ]);

        Production::query()
            ->where('status', Production::STATUS_APPROVED)
            ->whereNull('work_status')
            ->update(['work_status' => Production::WORK_QUEUED]);

        Production::query()
            ->where('status', Production::STATUS_IN_PROGRESS)
            ->where('work_status', Production::WORK_READY)
            ->whereDoesntHave('productionReports', function ($query): void {
                $query->where('type', ProductionReport::TYPE_COMPLETION)
                    ->where('status', ProductionReport::STATUS_PENDING);
            })
            ->each(function (Production $production): void {
                ProductionReport::query()->create([
                    'code' => \App\Support\ProductionReportCodeGenerator::generate(),
                    'type' => ProductionReport::TYPE_COMPLETION,
                    'production_id' => $production->id,
                    'status' => ProductionReport::STATUS_PENDING,
                    'notes' => 'Laporan dibuat otomatis dari status Siap Produksi.',
                    'submitted_by' => $production->confirmed_by,
                ]);
            });
    }

    public function down(): void
    {
        // No rollback for data backfill.
    }
};
