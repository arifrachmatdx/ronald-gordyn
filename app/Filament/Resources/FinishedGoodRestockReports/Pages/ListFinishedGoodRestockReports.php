<?php

namespace App\Filament\Resources\FinishedGoodRestockReports\Pages;

use App\Filament\Resources\Concerns\HasResourceBoardPage;
use App\Filament\Resources\FinishedGoodRestockReports\FinishedGoodRestockReportResource;
use App\Filament\Resources\FinishedGoodRestockReports\Tables\FinishedGoodRestockReportHistoryTable;
use App\Filament\Resources\FinishedGoodRestockReports\Widgets\FinishedGoodRestockReportHistoryStats;
use App\Filament\Resources\FinishedGoodRestockReports\Widgets\FinishedGoodRestockReportStats;
use App\Models\FinishedGoodRestockReport;
use App\Support\PanelAccess;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListFinishedGoodRestockReports extends ListRecords
{
    use HasResourceBoardPage;

    protected static string $resource = FinishedGoodRestockReportResource::class;

    protected function needsActionQuery(): Builder
    {
        $query = FinishedGoodRestockReport::query()->needsOwnerAction();

        if (PanelAccess::isPegawai()) {
            return $query->where('type', FinishedGoodRestockReport::TYPE_COMPLETION);
        }

        if (PanelAccess::isOwner()) {
            return $query->where(function (Builder $query): void {
                $query->where('type', FinishedGoodRestockReport::TYPE_REQUEST)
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
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->active()->where('status', FinishedGoodRestockReport::STATUS_APPROVED))
                ->badge(fn (): int => FinishedGoodRestockReport::query()->active()->where('status', FinishedGoodRestockReport::STATUS_APPROVED)->count()),
            'history' => Tab::make('Riwayat Laporan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->history())
                ->badge(fn (): int => FinishedGoodRestockReport::query()->history()->count()),
        ];
    }

    protected function applyNeedsActionScope(Builder $query): Builder
    {
        $query->where('status', FinishedGoodRestockReport::STATUS_PENDING);

        if (PanelAccess::isPegawai()) {
            return $query->where('type', FinishedGoodRestockReport::TYPE_COMPLETION);
        }

        if (PanelAccess::isOwner()) {
            return $query->where(function (Builder $query): void {
                $query->where('type', FinishedGoodRestockReport::TYPE_REQUEST)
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
            return FinishedGoodRestockReportHistoryTable::configure($table);
        }

        return $table;
    }

    protected function getHeaderWidgets(): array
    {
        if ($this->activeTab === 'history') {
            return [
                FinishedGoodRestockReportHistoryStats::class,
            ];
        }

        return [
            FinishedGoodRestockReportStats::class,
        ];
    }

    protected function getTableHeading(): ?string
    {
        return match ($this->activeTab) {
            'proses' => 'Laporan yang sedang diproses Bagian Produksi',
            'history' => 'Riwayat laporan restock',
            default => PanelAccess::isPegawai()
                ? 'Hasil restock yang perlu diterima Pegawai'
                : 'Laporan yang perlu ditindak Owner',
        };
    }
}
