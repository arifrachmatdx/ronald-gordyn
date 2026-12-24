<?php

namespace App\Filament\Resources\StockProcurements\Pages;

use App\Filament\Resources\StockProcurements\StockProcurementResource;
use App\Filament\Resources\StockProcurements\Tables\StockProcurementHistoryTable;
use App\Filament\Resources\StockProcurements\Widgets\StockProcurementHistoryStats;
use App\Filament\Resources\StockProcurements\Widgets\StockProcurementStats;
use App\Models\StockProcurement;
use App\Support\StockProcurementSync;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListStockProcurements extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = StockProcurementResource::class;

    public function mount(): void
    {
        parent::mount();

        StockProcurementSync::syncAll();
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'aktif';
    }

    public function getTabs(): array
    {
        return [
            'aktif' => Tab::make('Pengadaan Aktif')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->active())
                ->badge(fn (): int => StockProcurement::query()->active()->count()),
            'history' => Tab::make('Riwayat Pengadaan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->history())
                ->badge(fn (): int => StockProcurement::query()->history()->count()),
        ];
    }

    public function table(Table $table): Table
    {
        if ($this->activeTab === 'history') {
            return StockProcurementHistoryTable::configure($table);
        }

        return $table;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sync')
                ->label('Sinkronkan Stok')
                ->icon('heroicon-o-arrow-path')
                ->visible(fn (): bool => $this->activeTab !== 'history')
                ->action(function (): void {
                    $synced = StockProcurementSync::syncAll();

                    Notification::make()
                        ->title('Sinkronisasi selesai')
                        ->body($synced > 0
                            ? "{$synced} pengadaan baru ditambahkan dari stok menipis/habis."
                            : 'Tidak ada pengadaan baru. Data sudah sinkron.')
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        if ($this->activeTab === 'history') {
            return [
                StockProcurementHistoryStats::class,
            ];
        }

        return [
            StockProcurementStats::class,
        ];
    }
}
