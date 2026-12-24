<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\ActivityLog;
use App\Models\CustomerOrder;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Filament\ResourceTables;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\ColumnManagerLayout;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogsTable
{
    public static function configure(Table $table, string $category = ActivityLogger::CATEGORY_ORDERS): Table
    {
        return ResourceTables::modern($table)
            ->heading(self::heading($category))
            ->description(self::description($category))
            ->columns(self::columns($category))
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->filters(self::filters($category), layout: FiltersLayout::AboveContentCollapsible)
            ->filtersFormColumns([
                'default' => 1,
                'md' => 2,
                'xl' => 4,
            ])
            ->deferFilters(false)
            ->columnManagerLayout(ColumnManagerLayout::Dropdown)
            ->columnManagerMaxHeight('16rem');
    }

    protected static function heading(string $category): string
    {
        return match ($category) {
            ActivityLogger::CATEGORY_PRODUCTION => 'Log Ajukan Produksi',
            ActivityLogger::CATEGORY_RESTOCK => 'Log Pengajuan Restock',
            ActivityLogger::CATEGORY_MASTER => 'Log Penambahan Data Owner',
            default => 'Log Aktivitas Pesanan',
        };
    }

    protected static function description(string $category): string
    {
        return match ($category) {
            ActivityLogger::CATEGORY_PRODUCTION => 'Riwayat pengajuan dan proses produksi barang jadi.',
            ActivityLogger::CATEGORY_RESTOCK => 'Riwayat pengajuan restock barang jadi dan persetujuannya.',
            ActivityLogger::CATEGORY_MASTER => 'Riwayat penambahan/perubahan data master oleh Owner.',
            default => 'Riwayat aksi semua role pada pesanan. Atur periode dan filter di bawah.',
        };
    }

    /**
     * @return array<int, TextColumn>
     */
    protected static function columns(string $category): array
    {
        $referenceLabel = match ($category) {
            ActivityLogger::CATEGORY_PRODUCTION => 'Produksi',
            ActivityLogger::CATEGORY_RESTOCK => 'Pengajuan',
            ActivityLogger::CATEGORY_MASTER => 'Data',
            default => 'Pesanan',
        };

        return [
            TextColumn::make('created_at')
                ->label('Waktu')
                ->dateTime('d/m/y H:i')
                ->sortable()
                ->wrapHeader()
                ->width('8rem'),
            TextColumn::make('reference')
                ->label($referenceLabel)
                ->badge()
                ->color('primary')
                ->state(fn (ActivityLog $record): string => $record->reference_label)
                ->description(fn (ActivityLog $record): ?string => $record->reference_detail)
                ->wrapHeader()
                ->searchable(query: function (Builder $query, string $search): Builder {
                    return $query->where(function (Builder $q) use ($search): void {
                        $q->where('description', 'like', "%{$search}%")
                            ->orWhere('properties->reference', 'like', "%{$search}%")
                            ->orWhere('properties->product_name', 'like', "%{$search}%")
                            ->orWhereHas('customerOrder', fn (Builder $order) => $order
                                ->where('code', 'like', "%{$search}%")
                                ->orWhereHas('customer', fn (Builder $customer) => $customer
                                    ->where('name', 'like', "%{$search}%")));
                    });
                }),
            TextColumn::make('action')
                ->label('Aktivitas')
                ->badge()
                ->wrapHeader()
                ->formatStateUsing(fn (string $state): string => ActivityLogger::actionLabel($state))
                ->color(fn (string $state): string => ActivityLogger::actionColor($state))
                ->searchable(),
            TextColumn::make('user.name')
                ->label('Oleh')
                ->searchable()
                ->sortable()
                ->placeholder('-')
                ->wrapHeader()
                ->description(fn (ActivityLog $record): ?string => $record->role_name),
            TextColumn::make('description')
                ->label('Detail')
                ->wrap()
                ->wrapHeader()
                ->searchable()
                ->limit(60)
                ->toggleable(isToggledHiddenByDefault: true),
        ];
    }

    /**
     * @return array<int, Filter|SelectFilter>
     */
    protected static function filters(string $category): array
    {
        $filters = [
            Filter::make('period')
                ->label('Periode')
                ->columnSpanFull()
                ->schema([
                    ToggleButtons::make('preset')
                        ->label('Periode')
                        ->options([
                            'today' => 'Hari Ini',
                            'this_month' => 'Bulan Ini',
                            'custom' => 'Kustom',
                        ])
                        ->default('today')
                        ->inline()
                        ->grouped()
                        ->live()
                        ->required(),
                    Grid::make(2)
                        ->schema([
                            DatePicker::make('from')
                                ->label('Dari tanggal')
                                ->native(false)
                                ->displayFormat('d M Y')
                                ->placeholder('Pilih tanggal awal'),
                            DatePicker::make('until')
                                ->label('Sampai tanggal')
                                ->native(false)
                                ->displayFormat('d M Y')
                                ->placeholder('Pilih tanggal akhir'),
                        ])
                        ->visible(fn ($get): bool => ($get('preset') ?? '') === 'custom'),
                ])
                ->query(function (Builder $query, array $data): Builder {
                    $preset = $data['preset'] ?? 'today';

                    return $query->forPeriod(
                        $preset,
                        $data['from'] ?? null,
                        $data['until'] ?? null,
                    );
                })
                ->default([
                    'preset' => 'today',
                ])
                ->indicateUsing(function (array $data): ?string {
                    $preset = $data['preset'] ?? null;

                    return match ($preset) {
                        'today' => 'Hari ini',
                        'this_month' => 'Bulan ini',
                        'custom' => filled($data['from'] ?? null) || filled($data['until'] ?? null)
                            ? 'Kustom: ' . ($data['from'] ?? '…') . ' – ' . ($data['until'] ?? '…')
                            : 'Periode kustom',
                        default => null,
                    };
                }),
        ];

        if ($category === ActivityLogger::CATEGORY_ORDERS) {
            $filters[] = SelectFilter::make('customer_order_id')
                ->label('Pesanan')
                ->options(fn (): array => CustomerOrder::query()
                    ->orderByDesc('created_at')
                    ->limit(100)
                    ->pluck('code', 'id')
                    ->all())
                ->searchable()
                ->preload();
        }

        $filters[] = SelectFilter::make('user_id')
            ->label('Karyawan')
            ->options(fn (): array => User::query()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all())
            ->searchable()
            ->preload();

        $filters[] = SelectFilter::make('role_name')
            ->label('Role')
            ->options(function () use ($category): array {
                return ActivityLog::query()
                    ->forCategory($category)
                    ->whereNotNull('role_name')
                    ->distinct()
                    ->orderBy('role_name')
                    ->pluck('role_name', 'role_name')
                    ->all();
            });

        $filters[] = SelectFilter::make('action')
            ->label('Jenis aktivitas')
            ->options(ActivityLogger::actionOptions($category));

        return $filters;
    }
}
