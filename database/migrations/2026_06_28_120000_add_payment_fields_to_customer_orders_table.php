<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->string('payment_type')->default('full')->after('total_amount');
            $table->decimal('amount_paid', 15, 2)->default(0)->after('payment_type');
            $table->timestamp('fully_paid_at')->nullable()->after('amount_paid');
        });

        DB::table('customer_orders')
            ->where('status', 'completed')
            ->where('total_amount', '>', 0)
            ->update([
                'payment_type' => 'full',
                'amount_paid' => DB::raw('total_amount'),
                'fully_paid_at' => DB::raw('COALESCE(completed_at, updated_at)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->dropColumn(['payment_type', 'amount_paid', 'fully_paid_at']);
        });
    }
};
