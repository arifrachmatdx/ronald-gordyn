<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_stock_reductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('production_item_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->foreignId('material_stock_id')
                ->constrained()
                ->restrictOnDelete();
            $table->unsignedInteger('quantity_reduced');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->foreignId('reduced_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reduced_at');
            $table->timestamps();
        });

        DB::table('production_items')
            ->join('productions', 'productions.id', '=', 'production_items.production_id')
            ->where('productions.status', 'completed')
            ->whereNotNull('productions.produced_at')
            ->orderBy('production_items.id')
            ->select([
                'production_items.id as production_item_id',
                'production_items.production_id',
                'production_items.material_stock_id',
                'production_items.quantity_used as quantity_reduced',
                'productions.produced_by as reduced_by',
                'productions.produced_at as reduced_at',
            ])
            ->get()
            ->each(function (object $row): void {
                DB::table('production_stock_reductions')->insert([
                    'production_id' => $row->production_id,
                    'production_item_id' => $row->production_item_id,
                    'material_stock_id' => $row->material_stock_id,
                    'quantity_reduced' => $row->quantity_reduced,
                    'stock_before' => 0,
                    'stock_after' => 0,
                    'reduced_by' => $row->reduced_by,
                    'reduced_at' => $row->reduced_at,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_stock_reductions');
    }
};
