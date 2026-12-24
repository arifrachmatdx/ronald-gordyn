<?php

namespace App\Filament\Resources\CustomOrderReports\Pages;

use App\Filament\Resources\Concerns\HasResourceBoardPage;
use App\Filament\Resources\CustomOrderReports\CustomOrderReportResource;
use App\Filament\Resources\CustomOrderReports\Tables\CustomOrderReportsTable;
use App\Filament\Resources\CustomOrderReports\Widgets\CustomOrderReportStats;
use App\Models\CustomOrderReport;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListCustomOrderReports extends ListRecords
{
    use HasResourceBoardPage;

    protected static string $resource = CustomOrderReportResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            CustomOrderReportStats::class,
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'aktif';
    }

    public function getTabs(): array
    {
        return [
            'aktif' => Tab::make('Laporan Aktif')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->active())
                ->badge(fn (): int => CustomOrderReport::query()->active()->count()),
            'history' => Tab::make('Riwayat')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->history())
                ->badge(fn (): int => CustomOrderReport::query()->history()->count()),
        ];
    }

    public function table(Table $table): Table
    {
        return CustomOrderReportsTable::configure($table);
    }
}
