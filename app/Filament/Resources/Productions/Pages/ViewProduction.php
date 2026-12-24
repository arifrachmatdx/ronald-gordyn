<?php

namespace App\Filament\Resources\Productions\Pages;

use App\Filament\Resources\Productions\Actions\ConfirmProductionWarehouseAction;
use App\Filament\Resources\Productions\Actions\StartProductionWorkAction;
use App\Filament\Resources\Productions\Actions\SubmitProductionCompletionReportAction;
use App\Filament\Resources\Productions\Actions\SubmitProductionReportAction;
use App\Filament\Resources\Productions\Actions\UpdateProductionWorkStatusAction;
use App\Filament\Resources\Productions\ProductionResource;
use App\Support\PanelAccess;
use Filament\Resources\Pages\ViewRecord;

class ViewProduction extends ViewRecord
{
    protected static string $resource = ProductionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ConfirmProductionWarehouseAction::make(),
            StartProductionWorkAction::make(),
            UpdateProductionWorkStatusAction::make(),
            SubmitProductionCompletionReportAction::make(),
            SubmitProductionReportAction::make()
                ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()
                    && $this->getRecord()->canSubmitReport()),
        ];
    }
}
