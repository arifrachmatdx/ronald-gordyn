<?php

namespace App\Filament\Resources\ProductionReports;

use App\Filament\Resources\ProductionReports\Pages\ListProductionReports;
use App\Filament\Resources\ProductionReports\Pages\ViewProductionReport;
use App\Filament\Resources\ProductionReports\Schemas\ProductionReportInfolist;
use App\Filament\Resources\ProductionReports\Tables\ProductionReportHistoryTable;
use App\Filament\Resources\ProductionReports\Tables\ProductionReportsTable;
use App\Filament\Resources\ProductionReports\Widgets\ProductionReportHistoryStats;
use App\Filament\Resources\ProductionReports\Widgets\ProductionReportStats;
use App\Models\ProductionReport;
use App\Support\Filament\NavigationGroups;
use App\Support\PanelAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProductionReportResource extends Resource
{
    protected static ?string $model = ProductionReport::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::PERSETUJUAN;

    protected static ?string $modelLabel = 'Laporan Produksi';

    protected static ?string $pluralModelLabel = 'Laporan Produksi';

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return PanelAccess::isPegawai()
            ? 'Terima Hasil Produksi'
            : 'Setujui Produksi';
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProductionReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductionReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            ProductionReportStats::class,
            ProductionReportHistoryStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductionReports::route('/'),
            'view' => ViewProductionReport::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $query = static::getModel()::query()->needsOwnerAction();

        if (PanelAccess::isPegawai()) {
            $query->where('type', ProductionReport::TYPE_COMPLETION);
        } elseif (PanelAccess::isOwner()) {
            $query->where(function (Builder $query): void {
                $query->where('type', ProductionReport::TYPE_REQUEST)
                    ->orWhereNull('type');
            });
        }

        $count = $query->count();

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
                'submittedBy',
                'reviewedBy',
                'production.items.materialStock.material.category',
                'production.items.materialStock.material.unit',
                'production.submittedBy',
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
