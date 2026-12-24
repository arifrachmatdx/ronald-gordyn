<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_order_material_items', function (Blueprint $table) {
            $table->decimal('quantity_per_unit', 12, 2)->unsigned()->change();
            $table->decimal('quantity_total', 12, 2)->unsigned()->change();
        });

        Schema::table('production_items', function (Blueprint $table) {
            $table->decimal('quantity_per_unit', 12, 2)->unsigned()->change();
            $table->decimal('quantity_used', 12, 2)->unsigned()->change();
        });

        Schema::table('material_stocks', function (Blueprint $table) {
            $table->decimal('stock', 12, 2)->unsigned()->default(0)->change();
            $table->decimal('minimum_stock', 12, 2)->unsigned()->default(0)->change();
        });

        Schema::table('production_stock_reductions', function (Blueprint $table) {
            $table->decimal('quantity_reduced', 12, 2)->unsigned()->change();
            $table->decimal('stock_before', 12, 2)->unsigned()->change();
            $table->decimal('stock_after', 12, 2)->unsigned()->change();
        });

        if (Schema::hasTable('finished_good_restock_stock_reductions')) {
            Schema::table('finished_good_restock_stock_reductions', function (Blueprint $table) {
                $table->decimal('quantity_per_unit', 12, 2)->unsigned()->change();
                $table->decimal('quantity_reduced', 12, 2)->unsigned()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('customer_order_material_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity_per_unit')->change();
            $table->unsignedInteger('quantity_total')->change();
        });

        Schema::table('production_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity_per_unit')->change();
            $table->unsignedInteger('quantity_used')->change();
        });

        Schema::table('material_stocks', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(0)->change();
            $table->unsignedInteger('minimum_stock')->default(0)->change();
        });

        Schema::table('production_stock_reductions', function (Blueprint $table) {
            $table->unsignedInteger('quantity_reduced')->change();
            $table->unsignedInteger('stock_before')->change();
            $table->unsignedInteger('stock_after')->change();
        });

        if (Schema::hasTable('finished_good_restock_stock_reductions')) {
            Schema::table('finished_good_restock_stock_reductions', function (Blueprint $table) {
                $table->unsignedInteger('quantity_per_unit')->change();
                $table->unsignedInteger('quantity_reduced')->change();
            });
        }
    }
};
