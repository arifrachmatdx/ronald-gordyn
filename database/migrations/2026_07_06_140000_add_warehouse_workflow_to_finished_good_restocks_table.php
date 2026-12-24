<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finished_good_restocks', function (Blueprint $table) {
            $table->string('work_status')->nullable()->after('status');
            $table->text('work_notes')->nullable()->after('work_status');
            $table->foreignId('confirmed_by')
                ->nullable()
                ->after('work_notes')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable()->after('confirmed_by');
        });
    }

    public function down(): void
    {
        Schema::table('finished_good_restocks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('confirmed_by');
            $table->dropColumn(['work_status', 'work_notes', 'confirmed_at']);
        });
    }
};
