<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity_per_unit')
                ->default(1)
                ->after('material_stock_id');
        });

        DB::table('production_items')
            ->join('productions', 'productions.id', '=', 'production_items.production_id')
            ->update([
                'quantity_per_unit' => DB::raw('GREATEST(1, FLOOR(production_items.quantity_used / GREATEST(productions.quantity, 1)))'),
            ]);
    }

    public function down(): void
    {
        Schema::table('production_items', function (Blueprint $table) {
            $table->dropColumn('quantity_per_unit');
        });
    }
};
