<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('category', 32)
                ->default('orders')
                ->after('role_name')
                ->index();
        });

        DB::table('activity_logs')
            ->whereNull('category')
            ->orWhere('category', '')
            ->update(['category' => 'orders']);

        // Klasifikasikan ulang berdasarkan prefix action yang sudah ada.
        DB::table('activity_logs')
            ->where('action', 'like', 'order.%')
            ->orWhere('action', 'like', 'custom_report.%')
            ->update(['category' => 'orders']);
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};
