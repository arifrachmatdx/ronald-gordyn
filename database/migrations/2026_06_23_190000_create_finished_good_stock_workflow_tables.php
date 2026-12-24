<?php

use App\Models\FinishedGoodStock;
use App\Models\Production;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finished_good_stocks', function (Blueprint $table) {
            $table->id();
            $table->string('product_name')->unique();
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('minimum_stock')->default(0);
            $table->decimal('unit_selling_price', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('finished_good_restocks', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('finished_good_stock_id')->constrained()->cascadeOnDelete();
            $table->foreignId('production_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('stock_snapshot')->default(0);
            $table->unsignedInteger('minimum_stock_snapshot')->default(0);
            $table->unsignedInteger('quantity_needed')->default(0);
            $table->decimal('unit_selling_price', 15, 2)->nullable();
            $table->string('stock_condition');
            $table->string('status')->default('pending');
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('finished_good_restock_reports', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('finished_good_restock_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('recommended_quantity')->default(0);
            $table->unsignedInteger('quantity')->default(0);
            $table->decimal('unit_selling_price', 15, 2)->default(0);
            $table->string('status')->default('pending');
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::table('productions', function (Blueprint $table) {
            $table->foreignId('finished_good_stock_id')
                ->nullable()
                ->after('unit_selling_price')
                ->constrained()
                ->nullOnDelete();
            $table->foreignId('finished_good_restock_id')
                ->nullable()
                ->after('finished_good_stock_id')
                ->constrained()
                ->nullOnDelete();
        });

        $this->seedStocksFromCompletedProductions();
    }

    public function down(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('finished_good_restock_id');
            $table->dropConstrainedForeignId('finished_good_stock_id');
        });

        Schema::dropIfExists('finished_good_restock_reports');
        Schema::dropIfExists('finished_good_restocks');
        Schema::dropIfExists('finished_good_stocks');
    }

    protected function seedStocksFromCompletedProductions(): void
    {
        Production::query()
            ->where('status', Production::STATUS_COMPLETED)
            ->orderBy('id')
            ->get(['product_name', 'quantity', 'unit_selling_price'])
            ->groupBy('product_name')
            ->each(function ($productions, string $productName): void {
                $totalQuantity = $productions->sum('quantity');
                $latestPrice = (float) $productions->last()->unit_selling_price;

                FinishedGoodStock::query()->create([
                    'product_name' => $productName,
                    'stock' => $totalQuantity,
                    'minimum_stock' => 0,
                    'unit_selling_price' => $latestPrice,
                ]);
            });
    }
};
