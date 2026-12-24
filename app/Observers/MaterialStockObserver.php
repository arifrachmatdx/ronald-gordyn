<?php

namespace App\Observers;

use App\Models\MaterialStock;
use App\Support\StockProcurementSync;

class MaterialStockObserver
{
    public function created(MaterialStock $materialStock): void
    {
        $this->handleStockChange($materialStock);
    }

    public function updated(MaterialStock $materialStock): void
    {
        $this->handleStockChange($materialStock);
    }

    protected function handleStockChange(MaterialStock $materialStock): void
    {
        if ($materialStock->requiresProcurement()) {
            StockProcurementSync::syncFromMaterialStock($materialStock);

            return;
        }

        StockProcurementSync::cancelResolvedProcurements();
    }
}
