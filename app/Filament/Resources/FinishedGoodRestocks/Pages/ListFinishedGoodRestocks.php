<?php

namespace App\Filament\Resources\FinishedGoodRestocks\Pages;

use App\Filament\Resources\FinishedGoodRestocks\FinishedGoodRestockResource;
use App\Filament\Resources\FinishedGoodRestocks\Tables\FinishedGoodRestockHistoryTable;
use App\Filament\Resources\FinishedGoodRestocks\Tables\FinishedGoodRestocksTable;
use App\Filament\Resources\FinishedGoodRestocks\Widgets\FinishedGoodRestockHistoryStats;
use App\Filament\Resources\FinishedGoodRestocks\Widgets\FinishedGoodRestockStats;
use App\Models\FinishedGoodRestock;
use App\Support\FinishedGoodRestockSync;
use App\Support\PanelAccess;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListFinishedGoodRestocks extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = FinishedGoodRestockResource::class;

    public function mount(): void
    {
        parent::mount();

        FinishedGoodRestockSync::syncAll();
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'aktif';
    }

    public function getTabs(): array
    {
        if (PanelAccess::isBagianProduksi()) {
            return [
                'aktif' => Tab::make('Antrian Restock')
                    ->modifyQueryUsing(fn (Builder $query): Builder => $query->warehouseQueue())
                    ->badge(fn (): int => FinishedGoodRestock::query()->warehouseQueue()->count()),
                'history' => Tab::make('Riwayat Restock')
                    ->modifyQueryUsing(fn (Builder $query): Builder => $query->history())
                    ->badge(fn (): int => FinishedGoodRestock::query()->history()->count()),
            ];
        }

        return [
            'aktif' => Tab::make('Restock Aktif')
                ->modifyQueryUsing(fn (Builder $query): Builder => PanelAccess::isOwnerOrSuperAdmin()
                    ? $query->ownerTracked()
                    : $query->active())
                ->badge(fn (): int => PanelAccess::isOwnerOrSuperAdmin()
                    ? FinishedGoodRestock::query()->ownerTracked()->count()
                    : FinishedGoodRestock::query()->active()->count()),
            'history' => Tab::make('Riwayat Restock')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->history())
                ->badge(fn (): int => FinishedGoodRestock::query()->history()->count()),
        ];
    }

    public function table(Table $table): Table
    {
        if ($this->activeTab === 'history') {
            return FinishedGoodRestockHistoryTable::configure($table);
        }

        return FinishedGoodRestocksTable::configure($table);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->label('Sinkronkan Stok')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn (): bool => $this->activeTab !== 'history' && ! PanelAccess::isBagianProduksi())
                ->action(function (): void {
                    $synced = FinishedGoodRestockSync::syncAll();

                    Notification::make()
                        ->title('Sinkronisasi selesai')
                        ->body($synced > 0
                            ? "{$synced} restock baru ditambahkan dari stok menipis/habis."
                            : 'Tidak ada restock baru. Data sudah sinkron.')
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        if ($this->activeTab === 'history') {
            return [
                FinishedGoodRestockHistoryStats::class,
            ];
        }

        return [
            FinishedGoodRestockStats::class,
        ];
    }
}
