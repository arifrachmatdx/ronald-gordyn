<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')
                ->unique()
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('minimum_stock')->default(0);
            $table->timestamps();
        });

        if (Schema::hasColumn('materials', 'stock')) {
            DB::table('materials')->orderBy('id')->each(function (object $material): void {
                DB::table('material_stocks')->insert([
                    'material_id' => $material->id,
                    'purchase_price' => $material->purchase_price,
                    'selling_price' => $material->selling_price,
                    'stock' => $material->stock,
                    'minimum_stock' => $material->minimum_stock,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            Schema::table('materials', function (Blueprint $table) {
                $table->dropColumn([
                    'purchase_price',
                    'selling_price',
                    'stock',
                    'minimum_stock',
                ]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->decimal('purchase_price', 15, 2)->default(0);
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('minimum_stock')->default(0);
        });

        DB::table('material_stocks')->orderBy('id')->each(function (object $stock): void {
            DB::table('materials')
                ->where('id', $stock->material_id)
                ->update([
                    'purchase_price' => $stock->purchase_price,
                    'selling_price' => $stock->selling_price,
                    'stock' => $stock->stock,
                    'minimum_stock' => $stock->minimum_stock,
                ]);
        });

        Schema::dropIfExists('material_stocks');
    }
};
