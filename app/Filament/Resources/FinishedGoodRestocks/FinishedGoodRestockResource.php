<?php

namespace App\Filament\Resources\FinishedGoodRestocks;

use App\Filament\Resources\FinishedGoodRestocks\Pages\ListFinishedGoodRestocks;
use App\Filament\Resources\FinishedGoodRestocks\Pages\ViewFinishedGoodRestock;
use App\Filament\Resources\FinishedGoodRestocks\Schemas\FinishedGoodRestockInfolist;
use App\Filament\Resources\FinishedGoodRestocks\Tables\FinishedGoodRestocksTable;
use App\Filament\Resources\FinishedGoodRestocks\Widgets\FinishedGoodRestockHistoryStats;
use App\Filament\Resources\FinishedGoodRestocks\Widgets\FinishedGoodRestockStats;
use App\Models\FinishedGoodRestock;
use App\Support\Filament\NavigationGroups;
use App\Support\PanelAccess;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class FinishedGoodRestockResource extends Resource
{
    protected static ?string $model = FinishedGoodRestock::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPath;

    protected static ?string $navigationLabel = 'Restock Barang Jadi';

    protected static ?string $modelLabel = 'Restock Barang Jadi';

    protected static ?string $pluralModelLabel = 'Restock Barang Jadi';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string | UnitEnum | null
    {
        return NavigationGroups::RESTOCK;
    }

    public static function getNavigationLabel(): string
    {
        if (PanelAccess::isBagianProduksi()) {
            return 'Antrian Restock';
        }

        return PanelAccess::isOwnerOrSuperAdmin()
            ? 'Data Restock'
            : 'Ajukan Restock';
    }

    public static function getNavigationSort(): ?int
    {
        return 1;
    }

    public static function infolist(Schema $schema): Schema
    {
        return FinishedGoodRestockInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FinishedGoodRestocksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            FinishedGoodRestockStats::class,
            FinishedGoodRestockHistoryStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinishedGoodRestocks::route('/'),
            'view' => ViewFinishedGoodRestock::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $query = PanelAccess::isBagianProduksi()
            ? static::getModel()::query()->warehouseQueue()
            : (PanelAccess::isOwnerOrSuperAdmin()
                ? static::getModel()::query()->ownerTracked()
                : static::getModel()::query()->active());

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
                'finishedGoodStock',
                'pendingReport',
                'production',
                'confirmedBy',
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }
}
