<?php

namespace App\Filament\Resources\CustomOrderReports;

use App\Filament\Resources\CustomOrderReports\Pages\ListCustomOrderReports;
use App\Filament\Resources\CustomOrderReports\Pages\ViewCustomOrderReport;
use App\Filament\Resources\CustomOrderReports\Schemas\CustomOrderReportInfolist;
use App\Filament\Resources\CustomOrderReports\Tables\CustomOrderReportsTable;
use App\Models\CustomOrderReport;
use App\Support\Filament\NavigationGroups;
use App\Support\PanelAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CustomOrderReportResource extends Resource
{
    protected static ?string $model = CustomOrderReport::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return PanelAccess::isPegawai()
            ? NavigationGroups::PEMESANAN
            : NavigationGroups::PRODUKSI;
    }

    public static function getNavigationLabel(): string
    {
        return PanelAccess::isPegawai()
            ? 'Terima Pesanan Custom'
            : 'Pesanan Custom';
    }

    protected static ?string $modelLabel = 'Laporan Pesanan Custom';

    protected static ?string $pluralModelLabel = 'Laporan Pesanan Custom';

    protected static ?int $navigationSort = 2;

    public static function infolist(Schema $schema): Schema
    {
        return CustomOrderReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CustomOrderReportsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomOrderReports::route('/'),
            'view' => ViewCustomOrderReport::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        if (PanelAccess::isPegawai()) {
            $count = static::getModel()::query()
                ->where('status', CustomOrderReport::STATUS_IN_PROGRESS)
                ->where('work_status', CustomOrderReport::WORK_READY)
                ->count();

            return $count > 0 ? (string) $count : null;
        }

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
                'customerOrder.customer',
                'customerOrder.materialItems.materialStock.material',
                'submittedBy',
                'confirmedBy',
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
