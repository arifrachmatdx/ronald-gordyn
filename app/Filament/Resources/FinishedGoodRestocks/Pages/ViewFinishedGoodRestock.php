<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Pages;

use App\Filament\Resources\FinishedGoodRestocks\Actions\ConfirmFinishedGoodRestockWarehouseAction;
use App\Filament\Resources\FinishedGoodRestocks\Actions\StartFinishedGoodRestockWorkAction;
use App\Filament\Resources\FinishedGoodRestocks\Actions\SubmitFinishedGoodRestockCompletionReportAction;
use App\Filament\Resources\FinishedGoodRestocks\Actions\SubmitFinishedGoodRestockReportAction;
use App\Filament\Resources\FinishedGoodRestocks\Actions\UpdateFinishedGoodRestockWorkStatusAction;
use App\Filament\Resources\FinishedGoodRestocks\FinishedGoodRestockResource;
use Filament\Resources\Pages\ViewRecord;

class ViewFinishedGoodRestock extends ViewRecord
{
    protected static string $resource = FinishedGoodRestockResource::class;

    protected function getHeaderActions(): array
    {
        return [
            SubmitFinishedGoodRestockReportAction::make(),
            ConfirmFinishedGoodRestockWarehouseAction::make(),
            StartFinishedGoodRestockWorkAction::make(),
            UpdateFinishedGoodRestockWorkStatusAction::make(),
            SubmitFinishedGoodRestockCompletionReportAction::make(),
        ];
    }
}
