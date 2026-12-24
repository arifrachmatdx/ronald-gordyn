<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Actions;

use App\Filament\Resources\Productions\ProductionResource;
use App\Models\FinishedGoodRestock;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;

class StartProductionFromRestockAction
{
    /** Aksi Filament untuk membuka form produksi baru dari restock barang jadi. */
    public static function make(): Action
    {
        return Action::make('startProduction')
            ->label('Mulai Produksi')
            ->icon('heroicon-o-wrench-screwdriver')
            ->color('primary')
            ->visible(function (Action $action): bool {
                $record = $action->getRecord();
                $user = Auth::user();

                return $record instanceof FinishedGoodRestock
                    && $record->canStartProduction()
                    && PanelAccess::isOwnerOrSuperAdmin()
                    && $user?->can('Create:Production');
            })
            ->url(fn (FinishedGoodRestock $record): string => ProductionResource::getUrl('create', [
                'finished_good_restock_id' => $record->id,
            ]));
    }
}
