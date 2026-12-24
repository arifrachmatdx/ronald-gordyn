<?php

namespace App\Observers;

use App\Models\FinishedGoodStock;
use App\Support\FinishedGoodRestockSync;

class FinishedGoodStockObserver
{
    public function created(FinishedGoodStock $finishedGoodStock): void
    {
        $this->syncRestock($finishedGoodStock);
    }

    public function updated(FinishedGoodStock $finishedGoodStock): void
    {
        $this->syncRestock($finishedGoodStock);
    }

    protected function syncRestock(FinishedGoodStock $finishedGoodStock): void
    {
        if ($finishedGoodStock->requiresRestock()) {
            FinishedGoodRestockSync::syncFromFinishedGoodStock($finishedGoodStock);

            return;
        }

        FinishedGoodRestockSync::cancelResolvedRestocks();
    }
}
