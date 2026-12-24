<?php

namespace App\Filament\Resources\ProductionReports\Pages;

use App\Filament\Resources\Concerns\HasResourceBoardPage;
use App\Filament\Resources\ProductionReports\ProductionReportResource;
use App\Filament\Resources\ProductionReports\Tables\ProductionReportHistoryTable;
use App\Filament\Resources\ProductionReports\Widgets\ProductionReportHistoryStats;
use App\Filament\Resources\ProductionReports\Widgets\ProductionReportStats;
use App\Models\ProductionReport;
use App\Support\PanelAccess;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListProductionReports extends ListRecords
{
    use HasResourceBoardPage;

    protected static string $resource = ProductionReportResource::class;

    /** Query laporan yang perlu ditindak sesuai peran pengguna. */
    protected function needsActionQuery(): Builder
    {
        $query = ProductionReport::query()->needsOwnerAction();

        if (PanelAccess::isPegawai()) {
            return $query->where('type', ProductionReport::TYPE_COMPLETION);
        }

        if (PanelAccess::isOwner()) {
            return $query->where(function (Builder $query): void {
                $query->where('type', ProductionReport::TYPE_REQUEST)
                    ->orWhereNull('type');
            });
        }

        return $query;
    }

    public function getTabs(): array
    {
        return [
            'aktif' => Tab::make(PanelAccess::isPegawai() ? 'Perlu Diterima' : 'Perlu Tindakan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $this->applyNeedsActionScope($query))
                ->badge(fn (): int => $this->needsActionQuery()->count()),
            'proses' => Tab::make('Sedang Diproses')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->active()->where('status', ProductionReport::STATUS_APPROVED))
                ->badge(fn (): int => ProductionReport::query()->active()->where('status', ProductionReport::STATUS_APPROVED)->count()),
            'history' => Tab::make('Riwayat Laporan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->history())
                ->badge(fn (): int => ProductionReport::query()->history()->count()),
        ];
    }

    protected function applyNeedsActionScope(Builder $query): Builder
    {
        $query->where('status', ProductionReport::STATUS_PENDING);

        if (PanelAccess::isPegawai()) {
            return $query->where('type', ProductionReport::TYPE_COMPLETION);
        }

        if (PanelAccess::isOwner()) {
            return $query->where(function (Builder $query): void {
                $query->where('type', ProductionReport::TYPE_REQUEST)
                    ->orWhereNull('type');
            });
        }

        return $query;
    }

    public function getDefaultActiveTab(): string | int | null
    {
        if ($this->needsActionQuery()->exists()) {
            return 'aktif';
        }

        return 'proses';
    }

    public function table(Table $table): Table
    {
        if ($this->activeTab === 'history') {
            return ProductionReportHistoryTable::configure($table);
        }

        return $table;
    }

    protected function getHeaderWidgets(): array
    {
        if ($this->activeTab === 'history') {
            return [
                ProductionReportHistoryStats::class,
            ];
        }

        return [
            ProductionReportStats::class,
        ];
    }
}
