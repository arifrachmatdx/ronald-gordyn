<?php

namespace App\Filament\Resources\Productions\Pages;

use App\Filament\Resources\Productions\ProductionResource;
use App\Filament\Resources\Productions\Tables\ProductionHistoryTable;
use App\Filament\Resources\Productions\Widgets\ProductionHistoryStats;
use App\Filament\Resources\Productions\Widgets\ProductionStats;
use App\Models\Production;
use App\Support\PanelAccess;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListProductions extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = ProductionResource::class;

    public function getDefaultActiveTab(): string | int | null
    {
        return 'aktif';
    }

    public function getTabs(): array
    {
        if (PanelAccess::isBagianProduksi()) {
            return [
                'aktif' => Tab::make('Antrian Produksi')
                    ->modifyQueryUsing(fn (Builder $query): Builder => $query->warehouseQueue())
                    ->badge(fn (): int => Production::query()->warehouseQueue()->count()),
                'history' => Tab::make('Riwayat Produksi')
                    ->modifyQueryUsing(fn (Builder $query): Builder => $query->history())
                    ->badge(fn (): int => Production::query()->history()->count()),
            ];
        }

        return [
            'aktif' => Tab::make('Produksi Aktif')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->active())
                ->badge(fn (): int => Production::query()->active()->count()),
            'history' => Tab::make('Riwayat Produksi')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->history())
                ->badge(fn (): int => Production::query()->history()->count()),
        ];
    }

    public function table(Table $table): Table
    {
        if ($this->activeTab === 'history') {
            return ProductionHistoryTable::configure($table);
        }

        return $table;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Ajukan Produksi')
                ->visible(fn (): bool => $this->activeTab !== 'history'
                    && PanelAccess::isOwnerOrSuperAdmin()),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        if ($this->activeTab === 'history') {
            return [
                ProductionHistoryStats::class,
            ];
        }

        return [
            ProductionStats::class,
        ];
    }
}
