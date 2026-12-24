<?php

use App\Models\FinishedGoodRestock;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('finished_good_restocks')
            ->where('status', FinishedGoodRestock::STATUS_APPROVED)
            ->whereNull('work_status')
            ->update(['work_status' => FinishedGoodRestock::WORK_QUEUED]);
    }

    public function down(): void
    {
        // No rollback needed.
    }
};
