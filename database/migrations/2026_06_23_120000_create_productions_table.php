<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productions', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('product_name');
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('status')->default('completed');
            $table->text('notes')->nullable();
            $table->foreignId('produced_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('produced_at')->nullable();
            $table->timestamps();
        });

        Schema::create('production_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('material_stock_id')
                ->constrained()
                ->restrictOnDelete();
            $table->unsignedInteger('quantity_used');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_items');
        Schema::dropIfExists('productions');
    }
};
