<?php

namespace App\Filament\Resources\ProcurementReports\Pages;

use App\Filament\Resources\ProcurementReports\ProcurementReportResource;
use App\Filament\Resources\ProcurementReports\Tables\ProcurementReportHistoryTable;
use App\Filament\Resources\ProcurementReports\Widgets\ProcurementReportHistoryStats;
use App\Filament\Resources\ProcurementReports\Widgets\ProcurementReportStats;
use App\Models\ProcurementReport;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use App\Filament\Resources\Concerns\HasResourceBoardPage;

class ListProcurementReports extends ListRecords
{
    use HasResourceBoardPage;
    protected static string $resource = ProcurementReportResource::class;

    public function getDefaultActiveTab(): string | int | null
    {
        return 'aktif';
    }

    public function getTabs(): array
    {
        return [
            'aktif' => Tab::make('Laporan Aktif')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->active())
                ->badge(fn (): int => ProcurementReport::query()->active()->count()),
            'history' => Tab::make('Riwayat Laporan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->history())
                ->badge(fn (): int => ProcurementReport::query()->history()->count()),
        ];
    }

    public function table(Table $table): Table
    {
        if ($this->activeTab === 'history') {
            return ProcurementReportHistoryTable::configure($table);
        }

        return $table;
    }

    protected function getHeaderWidgets(): array
    {
        if ($this->activeTab === 'history') {
            return [
                ProcurementReportHistoryStats::class,
            ];
        }

        return [
            ProcurementReportStats::class,
        ];
    }
}
