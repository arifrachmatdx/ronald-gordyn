<?php

namespace App\Support;

use App\Models\FinishedGoodRestock;
use App\Models\FinishedGoodStock;
use Illuminate\Support\Facades\DB;

class FinishedGoodRestockSync
{
    /**
     * Menyinkronkan semua stok barang jadi yang memerlukan restock.
     * Membatalkan restock aktif yang stoknya sudah kembali di atas minimum.
     */
    public static function syncAll(): int
    {
        $synced = 0;

        FinishedGoodStock::query()
            ->requiringRestock()
            ->each(function (FinishedGoodStock $finishedGoodStock) use (&$synced): void {
                if (self::syncFromFinishedGoodStock($finishedGoodStock)) {
                    $synced++;
                }
            });

        self::cancelResolvedRestocks();

        return $synced;
    }

    /**
     * Menyinkronkan record restock dari satu stok barang jadi.
     * Membuat restock baru atau memperbarui snapshot stok yang sudah ada.
     */
    public static function syncFromFinishedGoodStock(FinishedGoodStock $finishedGoodStock): bool
    {
        if (! $finishedGoodStock->requiresRestock()) {
            return false;
        }

        $existing = FinishedGoodRestock::query()
            ->where('finished_good_stock_id', $finishedGoodStock->id)
            ->whereIn('status', FinishedGoodRestock::activeStatuses())
            ->first();

        $attributes = self::buildSnapshotAttributes($finishedGoodStock);

        if ($existing) {
            $update = $attributes;

            if ($existing->status === FinishedGoodRestock::STATUS_PENDING) {
                $update['quantity_needed'] = FinishedGoodRestockRecommendation::forFinishedGoodStock($finishedGoodStock);
            }

            $existing->update($update);

            return false;
        }

        FinishedGoodRestock::query()->create([
            'code' => self::generateCode(),
            'finished_good_stock_id' => $finishedGoodStock->id,
            'quantity_needed' => FinishedGoodRestockRecommendation::forFinishedGoodStock($finishedGoodStock),
            ...$attributes,
        ]);

        return true;
    }

    /** Membatalkan restock aktif untuk stok barang jadi yang sudah tidak di bawah minimum. */
    public static function cancelResolvedRestocks(): void
    {
        FinishedGoodRestock::query()
            ->whereIn('status', FinishedGoodRestock::activeStatuses())
            ->whereHas('finishedGoodStock', fn ($query) => $query->whereColumn('stock', '>', 'minimum_stock'))
            ->update([
                'status' => FinishedGoodRestock::STATUS_CANCELLED,
            ]);
    }

    /**
     * Membangun atribut snapshot stok dan kondisi stok untuk record restock.
     *
     * @return array<string, mixed>
     */
    public static function buildSnapshotAttributes(FinishedGoodStock $finishedGoodStock): array
    {
        return [
            'stock_snapshot' => $finishedGoodStock->stock,
            'minimum_stock_snapshot' => $finishedGoodStock->minimum_stock,
            'stock_condition' => $finishedGoodStock->isOutOfStock()
                ? FinishedGoodRestock::CONDITION_OUT_OF_STOCK
                : FinishedGoodRestock::CONDITION_LOW_STOCK,
        ];
    }

    /** Membuat kode unik restock barang jadi dengan format RBJ-XXXX. */
    public static function generateCode(): string
    {
        return DB::transaction(function (): string {
            $lastNumber = FinishedGoodRestock::query()
                ->where('code', 'like', 'RBJ-%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('code');

            $next = 1;

            if (is_string($lastNumber) && preg_match('/RBJ-(\d+)$/', $lastNumber, $matches)) {
                $next = (int) $matches[1] + 1;
            }

            return 'RBJ-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
