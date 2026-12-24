<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\ActivityLogs\Tables\ActivityLogsTable;
use App\Models\ActivityLog;
use App\Support\ActivityLogger;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListActivityLogs extends ListRecords
{
    protected static string $resource = ActivityLogResource::class;

    protected static ?string $title = 'Log Aktivitas';

    public function getSubheading(): ?string
    {
        return 'Pantau aktivitas per kategori. Pilih tab di bawah, lalu filter periode di atas tabel.';
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return ActivityLogger::CATEGORY_ORDERS;
    }

    public function getTabs(): array
    {
        return [
            ActivityLogger::CATEGORY_ORDERS => Tab::make('Pemesanan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->forCategory(ActivityLogger::CATEGORY_ORDERS))
                ->badge(fn (): int => ActivityLog::query()
                    ->forCategory(ActivityLogger::CATEGORY_ORDERS)
                    ->forPeriod('today')
                    ->count()),
            ActivityLogger::CATEGORY_PRODUCTION => Tab::make('Ajukan Produksi')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->forCategory(ActivityLogger::CATEGORY_PRODUCTION))
                ->badge(fn (): int => ActivityLog::query()
                    ->forCategory(ActivityLogger::CATEGORY_PRODUCTION)
                    ->forPeriod('today')
                    ->count()),
            ActivityLogger::CATEGORY_RESTOCK => Tab::make('Pengajuan Restock')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->forCategory(ActivityLogger::CATEGORY_RESTOCK))
                ->badge(fn (): int => ActivityLog::query()
                    ->forCategory(ActivityLogger::CATEGORY_RESTOCK)
                    ->forPeriod('today')
                    ->count()),
            ActivityLogger::CATEGORY_MASTER => Tab::make('Data Owner')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->forCategory(ActivityLogger::CATEGORY_MASTER))
                ->badge(fn (): int => ActivityLog::query()
                    ->forCategory(ActivityLogger::CATEGORY_MASTER)
                    ->forPeriod('today')
                    ->count()),
        ];
    }

    public function table(Table $table): Table
    {
        $category = is_string($this->activeTab) && $this->activeTab !== ''
            ? $this->activeTab
            : ActivityLogger::CATEGORY_ORDERS;

        return ActivityLogsTable::configure($table, $category);
    }
}
