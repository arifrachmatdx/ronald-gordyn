<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_procurements', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('material_stock_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->unsignedInteger('stock_snapshot')->default(0);
            $table->unsignedInteger('minimum_stock_snapshot')->default(0);
            $table->unsignedInteger('quantity_needed')->default(0);
            $table->string('stock_condition'); // habis, menipis
            $table->string('status')->default('pending'); // pending, processing, received, cancelled
            $table->text('notes')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_procurements');
    }
};
