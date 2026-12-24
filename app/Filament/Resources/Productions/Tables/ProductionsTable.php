<?php

namespace App\Filament\Resources\Productions\Tables;

use App\Filament\Resources\Productions\Actions\ConfirmProductionWarehouseAction;
use App\Filament\Resources\Productions\Actions\StartProductionWorkAction;
use App\Filament\Resources\Productions\Actions\SubmitProductionCompletionReportAction;
use App\Filament\Resources\Productions\Actions\UpdateProductionWorkStatusAction;
use App\Models\Production;
use App\Support\Filament\ProductionKitchen;
use App\Support\Filament\ResourceDeleteActions;
use App\Support\Filament\ResourceTables;
use App\Support\PanelAccess;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductionsTable
{
    public static function configure(Table $table): Table
    {
        $table = ResourceTables::modern($table)->poll('5s');

        if (ProductionKitchen::shouldUseKitchenLayout()) {
            return ProductionKitchen::applyKitchenLayout(
                $table,
                'filament.tables.kitchen-recipe-card',
                ['product_name', 'code'],
            )
                ->defaultSort('created_at', 'desc')
                ->recordActions([
                    ConfirmProductionWarehouseAction::make(),
                    StartProductionWorkAction::make(),
                    UpdateProductionWorkStatusAction::make(),
                    SubmitProductionCompletionReportAction::make(),
                ])
                ->emptyStateHeading('Dapur kosong — belum ada antrian')
                ->emptyStateDescription('Resep produksi muncul di sini setelah pemilik menyetujui pengajuan.');
        }

        return $table
            ->columns([
                TextColumn::make('product_name')
                    ->label('Barang Jadi')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Production $record): string => $record->code),
                TextColumn::make('quantity')
                    ->label('Jumlah')
                    ->numeric(decimalPlaces: 0)
                    ->suffix(' unit')
                    ->sortable(),
                TextColumn::make('items_count')
                    ->label('Bahan')
                    ->counts('items')
                    ->badge()
                    ->color('info')
                    ->visible(fn (): bool => ! PanelAccess::isBagianProduksi()),
                TextColumn::make('unit_selling_price')
                    ->label('Harga/Unit')
                    ->money('IDR', locale: 'id')
                    ->description(fn (Production $record): ?string => $record->recommended_unit_price > 0
                        ? 'Rek: ' . number_format((float) $record->recommended_unit_price, 0, ',', '.')
                        : null)
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
                TextColumn::make('pendingReport.code')
                    ->label('Laporan Aktif')
                    ->badge()
                    ->color('warning')
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()
                        && ResourceTables::hasRelation(Production::class, 'pendingReport')),
                TextColumn::make('work_status')
                    ->label('Pengerjaan Produksi')
                    ->badge()
                    ->formatStateUsing(fn (Production $record): string => $record->work_status_label)
                    ->color(fn (Production $record): string => match ($record->work_status) {
                        Production::WORK_READY => 'success',
                        Production::WORK_CUTTING, Production::WORK_SEWING, Production::WORK_FINISHING => 'info',
                        default => 'gray',
                    })
                    ->visible(fn (): bool => ResourceTables::existsWhere(
                        Production::class,
                        fn ($query) => $query->whereNotNull('work_status'),
                        'production:work_status',
                    )),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Production $record): string => $record->status_label)
                    ->description(fn (Production $record): ?string => filled($record->rejection_reason)
                        ? "Ditolak: {$record->rejection_reason}"
                        : null)
                    ->color(fn (Production $record): string => match ($record->status) {
                        Production::STATUS_PENDING => 'warning',
                        Production::STATUS_APPROVED => 'gray',
                        Production::STATUS_IN_PROGRESS => 'info',
                        Production::STATUS_PROCESSING => 'info',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('submittedBy.name')
                    ->label('Diajukan Oleh')
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()
                        && ResourceTables::hasRelation(Production::class, 'submittedBy')),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ConfirmProductionWarehouseAction::make(),
                StartProductionWorkAction::make(),
                UpdateProductionWorkStatusAction::make(),
                SubmitProductionCompletionReportAction::make(),
                ResourceDeleteActions::row()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
            ])
            ->toolbarActions([
                ResourceDeleteActions::bulkGroup()
                    ->visible(fn (): bool => PanelAccess::isOwnerOrSuperAdmin()),
            ])
            ->emptyStateHeading(PanelAccess::isBagianProduksi()
                ? 'Tidak ada antrian produksi'
                : 'Tidak ada produksi aktif')
            ->emptyStateDescription(PanelAccess::isBagianProduksi()
                ? 'Antrian baru muncul setelah pemilik menyetujui pengajuan produksi.'
                : 'Klik “Ajukan Produksi” untuk mulai membuat barang jadi.');
    }
}
