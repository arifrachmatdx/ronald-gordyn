<?php

namespace App\Filament\Resources\FinishedGoodRestockReports;

use App\Filament\Resources\FinishedGoodRestockReports\Pages\ListFinishedGoodRestockReports;
use App\Filament\Resources\FinishedGoodRestockReports\Pages\ViewFinishedGoodRestockReport;
use App\Filament\Resources\FinishedGoodRestockReports\Schemas\FinishedGoodRestockReportInfolist;
use App\Filament\Resources\FinishedGoodRestockReports\Tables\FinishedGoodRestockReportsTable;
use App\Filament\Resources\FinishedGoodRestockReports\Widgets\FinishedGoodRestockReportHistoryStats;
use App\Filament\Resources\FinishedGoodRestockReports\Widgets\FinishedGoodRestockReportStats;
use App\Models\FinishedGoodRestockReport;
use App\Support\Filament\NavigationGroups;
use App\Support\PanelAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class FinishedGoodRestockReportResource extends Resource
{
    protected static ?string $model = FinishedGoodRestockReport::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroups::PERSETUJUAN;

    protected static ?string $modelLabel = 'Laporan Restock Barang Jadi';

    protected static ?string $pluralModelLabel = 'Laporan Restock Barang Jadi';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return PanelAccess::isPegawai()
            ? 'Terima Hasil Restock'
            : 'Setujui Restock';
    }

    public static function infolist(Schema $schema): Schema
    {
        return FinishedGoodRestockReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FinishedGoodRestockReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            FinishedGoodRestockReportStats::class,
            FinishedGoodRestockReportHistoryStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinishedGoodRestockReports::route('/'),
            'view' => ViewFinishedGoodRestockReport::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $query = static::getModel()::query()->needsOwnerAction();

        if (PanelAccess::isPegawai()) {
            $query->where('type', FinishedGoodRestockReport::TYPE_COMPLETION);
        } elseif (PanelAccess::isOwner()) {
            $query->where(function (Builder $query): void {
                $query->where('type', FinishedGoodRestockReport::TYPE_REQUEST)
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
                'finishedGoodRestock.finishedGoodStock',
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
