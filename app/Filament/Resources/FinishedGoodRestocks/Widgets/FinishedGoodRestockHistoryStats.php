<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\FinishedGoodRestock;

class FinishedGoodRestockHistoryStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Riwayat Restock';
    }

    protected function getBoardDescription(): string
    {
        return 'Ringkasan restock barang jadi yang sudah selesai atau dibatalkan.';
    }

    protected function getBoardCards(): array
    {
        $completed = FinishedGoodRestock::query()->where('status', FinishedGoodRestock::STATUS_COMPLETED)->count();
        $cancelled = FinishedGoodRestock::query()->where('status', FinishedGoodRestock::STATUS_CANCELLED)->count();

        return [
            [
                'label' => 'Selesai',
                'value' => $completed,
                'meta' => 'Restock selesai & stok bertambah',
                'tone' => 'done',
            ],
            [
                'label' => 'Dibatalkan',
                'value' => $cancelled,
                'meta' => 'Dibatalkan otomatis / manual',
                'tone' => 'type',
            ],
        ];
    }
}
