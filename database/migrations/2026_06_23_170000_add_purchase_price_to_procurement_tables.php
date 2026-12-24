<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_reports', function (Blueprint $table) {
            $table->decimal('purchase_price', 15, 2)
                ->default(0)
                ->after('quantity');
        });

        Schema::table('stock_procurements', function (Blueprint $table) {
            $table->decimal('purchase_price', 15, 2)
                ->nullable()
                ->after('quantity_needed');
        });
    }

    public function down(): void
    {
        Schema::table('stock_procurements', function (Blueprint $table) {
            $table->dropColumn('purchase_price');
        });

        Schema::table('procurement_reports', function (Blueprint $table) {
            $table->dropColumn('purchase_price');
        });
    }
};
