<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finished_good_restock_reports', function (Blueprint $table) {
            $table->string('type')->default('request')->after('code');
        });
    }

    public function down(): void
    {
        Schema::table('finished_good_restock_reports', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
