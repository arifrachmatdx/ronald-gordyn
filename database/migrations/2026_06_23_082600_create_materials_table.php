<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
        
            $table->foreignId('material_category_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        
            $table->foreignId('unit_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        
            $table->string('code')->unique(); // KAIN-BLACKOUT-001
            $table->string('name'); // Kain Blackout Abu-abu
            $table->string('brand')->nullable();
            $table->string('color')->nullable();
            $table->string('pattern')->nullable(); // Polos, floral, geometris
            $table->decimal('width_cm', 10, 2)->nullable();
            $table->decimal('length_cm', 10, 2)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
