<?php

namespace App\Filament\Resources\RevenueReports;

use App\Filament\Resources\RevenueReports\Pages\ListRevenueReports;
use App\Filament\Resources\RevenueReports\Tables\RevenueReportsTable;
use App\Models\OrderPayment;
use App\Support\Filament\NavigationGroups;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RevenueReportResource extends Resource
{
    protected static ?string $model = OrderPayment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowDownTray;

    protected static ?string $navigationLabel = 'Laporan Omzet';

    protected static ?string $modelLabel = 'Laporan Omzet';

    protected static ?string $pluralModelLabel = 'Laporan Omzet';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return NavigationGroups::OMZET;
    }

    public static function table(Table $table): Table
    {
        return RevenueReportsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRevenueReports::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'customerOrder.customer',
                'recordedBy',
            ]);
    }
}
