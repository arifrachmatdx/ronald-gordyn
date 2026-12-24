<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->replaceForeign('materials', 'material_category_id', 'material_categories', 'cascade');
        $this->replaceForeign('materials', 'unit_id', 'units', 'cascade');
        $this->replaceForeign('material_stocks', 'material_id', 'materials', 'cascade');
        $this->replaceForeign('stock_procurements', 'material_stock_id', 'material_stocks', 'cascade');
        $this->replaceForeign('procurement_reports', 'stock_procurement_id', 'stock_procurements', 'cascade');
        $this->replaceForeign('procurement_reports', 'supplier_id', 'suppliers', 'cascade');
        $this->replaceForeign('production_items', 'material_stock_id', 'material_stocks', 'cascade');
        $this->replaceForeign('production_stock_reductions', 'material_stock_id', 'material_stocks', 'cascade');
    }

    public function down(): void
    {
        $this->replaceForeign('materials', 'material_category_id', 'material_categories', 'restrict');
        $this->replaceForeign('materials', 'unit_id', 'units', 'restrict');
        $this->replaceForeign('material_stocks', 'material_id', 'materials', 'restrict');
        $this->replaceForeign('stock_procurements', 'material_stock_id', 'material_stocks', 'restrict');
        $this->replaceForeign('procurement_reports', 'stock_procurement_id', 'stock_procurements', 'restrict');
        $this->replaceForeign('procurement_reports', 'supplier_id', 'suppliers', 'restrict');
        $this->replaceForeign('production_items', 'material_stock_id', 'material_stocks', 'restrict');
        $this->replaceForeign('production_stock_reductions', 'material_stock_id', 'material_stocks', 'restrict');
    }

    protected function replaceForeign(
        string $table,
        string $column,
        string $referencedTable,
        string $onDelete,
    ): void {
        if ($this->foreignKeyExists($table, $column)) {
            Schema::table($table, function (Blueprint $blueprint) use ($column): void {
                $blueprint->dropForeign([$column]);
            });
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $referencedTable, $onDelete): void {
            $foreign = $blueprint->foreign($column)
                ->references('id')
                ->on($referencedTable)
                ->cascadeOnUpdate();

            match ($onDelete) {
                'cascade' => $foreign->cascadeOnDelete(),
                'set null' => $foreign->nullOnDelete(),
                default => $foreign->restrictOnDelete(),
            };
        });
    }

    protected function foreignKeyExists(string $table, string $column): bool
    {
        $database = Schema::getConnection()->getDatabaseName();

        $result = DB::selectOne(
            'SELECT COUNT(*) AS aggregate FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$database, $table, $column],
        );

        return (int) ($result->aggregate ?? 0) > 0;
    }
};
