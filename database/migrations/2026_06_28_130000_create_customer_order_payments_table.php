<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_order_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_order_id')->constrained()->cascadeOnDelete();
            $table->string('payment_kind');
            $table->decimal('amount', 15, 2);
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });

        DB::table('customer_orders')
            ->where('amount_paid', '>', 0)
            ->orderBy('id')
            ->get()
            ->each(function (object $order): void {
                DB::table('customer_order_payments')->insert([
                    'customer_order_id' => $order->id,
                    'payment_kind' => $order->payment_type === 'installment' && (float) $order->amount_paid < (float) $order->total_amount
                        ? 'down_payment'
                        : 'full',
                    'amount' => $order->amount_paid,
                    'proof_path' => null,
                    'recorded_by' => $order->created_by,
                    'paid_at' => $order->fully_paid_at ?? $order->updated_at,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_order_payments');
    }
};
