<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finished_good_restock_stock_reductions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('finished_good_restock_id');
            $table->unsignedBigInteger('material_stock_id');
            $table->unsignedInteger('quantity_per_unit');
            $table->unsignedInteger('quantity_reduced');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->unsignedBigInteger('reduced_by')->nullable();
            $table->timestamp('reduced_at');
            $table->timestamps();

            $table->foreign('finished_good_restock_id', 'fgrsr_restock_fk')
                ->references('id')
                ->on('finished_good_restocks')
                ->cascadeOnDelete();
            $table->foreign('material_stock_id', 'fgrsr_material_stock_fk')
                ->references('id')
                ->on('material_stocks')
                ->restrictOnDelete();
            $table->foreign('reduced_by', 'fgrsr_reduced_by_fk')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finished_good_restock_stock_reductions');
    }
};
