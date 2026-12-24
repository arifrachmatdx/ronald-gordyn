<?php

namespace App\Support;

use App\Models\FinishedGoodStock;

class FinishedGoodRestockRecommendation
{
    /** Menghitung jumlah restock yang direkomendasikan berdasarkan stok minimum (3× minimum, minimal 1). */
    public static function fromMinimumStock(int $minimumStock): int
    {
        return max($minimumStock * 3, 1);
    }

    /** Menghitung rekomendasi jumlah restock untuk satu stok barang jadi. */
    public static function forFinishedGoodStock(FinishedGoodStock $finishedGoodStock): int
    {
        return self::fromMinimumStock($finishedGoodStock->minimum_stock);
    }

    /** Menghitung rekomendasi jumlah restock dari record restock atau stok barang jadi terkait. */
    public static function forRestock(\App\Models\FinishedGoodRestock $restock): int
    {
        if ($restock->minimum_stock_snapshot > 0) {
            return self::fromMinimumStock($restock->minimum_stock_snapshot);
        }

        return self::forFinishedGoodStock($restock->finishedGoodStock);
    }
}
