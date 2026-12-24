<?php

namespace App\Filament\Resources\ProcurementReports;

use App\Filament\Resources\ProcurementReports\Pages\ListProcurementReports;
use App\Filament\Resources\ProcurementReports\Pages\ViewProcurementReport;
use App\Filament\Resources\ProcurementReports\Schemas\ProcurementReportInfolist;
use App\Filament\Resources\ProcurementReports\Tables\ProcurementReportsTable;
use App\Filament\Resources\ProcurementReports\Widgets\ProcurementReportHistoryStats;
use App\Filament\Resources\ProcurementReports\Widgets\ProcurementReportStats;
use App\Models\ProcurementReport;
use App\Support\Filament\NavigationGroups;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProcurementReportResource extends Resource
{
    protected static ?string $model = ProcurementReport::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::PERSETUJUAN;

    protected static ?string $navigationLabel = 'Setujui Pembelian';

    protected static ?string $modelLabel = 'Laporan Pengadaan';

    protected static ?string $pluralModelLabel = 'Laporan Pengadaan';

    protected static ?int $navigationSort = 1;

    public static function infolist(Schema $schema): Schema
    {
        return ProcurementReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProcurementReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            ProcurementReportStats::class,
            ProcurementReportHistoryStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProcurementReports::route('/'),
            'view' => ViewProcurementReport::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()->active()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'supplier',
                'submittedBy',
                'reviewedBy',
                'stockProcurement.materialStock.material.category',
                'stockProcurement.materialStock.material.unit',
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
