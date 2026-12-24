<?php

namespace App\Support;

use App\Models\MaterialStock;
use App\Models\StockProcurement;

class ProcurementRecommendation
{
    /** Menghitung jumlah pengadaan yang direkomendasikan berdasarkan stok minimum (3× minimum, minimal 1). */
    public static function fromMinimumStock(int $minimumStock): int
    {
        return max($minimumStock * 3, 1);
    }

    /** Menghitung rekomendasi jumlah pengadaan untuk satu stok material. */
    public static function forMaterialStock(MaterialStock $materialStock): int
    {
        return self::fromMinimumStock($materialStock->minimum_stock);
    }

    /** Menghitung rekomendasi jumlah pengadaan dari record pengadaan atau stok material terkait. */
    public static function forStockProcurement(StockProcurement $stockProcurement): int
    {
        if ($stockProcurement->minimum_stock_snapshot > 0) {
            return self::fromMinimumStock($stockProcurement->minimum_stock_snapshot);
        }

        return self::forMaterialStock($stockProcurement->materialStock);
    }
}
