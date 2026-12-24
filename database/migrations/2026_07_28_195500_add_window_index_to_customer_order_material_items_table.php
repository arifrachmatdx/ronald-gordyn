<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_order_material_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('window_index')->nullable()->after('customer_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('customer_order_material_items', function (Blueprint $table) {
            $table->dropColumn('window_index');
        });
    }
};
