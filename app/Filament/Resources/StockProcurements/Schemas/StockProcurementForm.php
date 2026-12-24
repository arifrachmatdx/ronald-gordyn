<?php

namespace App\Filament\Resources\StockProcurements\Schemas;

use App\Models\StockProcurement;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class StockProcurementForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pengadaan')
                    ->description('Ringkasan permintaan bahan. Ubah status lewat tombol aksi di halaman detail.')
                    ->icon(Heroicon::OutlinedShoppingCart)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('material_name')
                            ->label('Bahan')
                            ->disabled()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (TextInput $component, ?StockProcurement $record): void {
                                $component->state($record?->materialStock?->material?->name);
                            }),
                        TextInput::make('status_label')
                            ->label('Status')
                            ->disabled()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (TextInput $component, ?StockProcurement $record): void {
                                $component->state($record?->status_label);
                            }),
                        TextInput::make('supplier_name')
                            ->label('Supplier')
                            ->disabled()
                            ->dehydrated(false)
                            ->afterStateHydrated(function (TextInput $component, ?StockProcurement $record): void {
                                $component->state($record?->supplier?->name);
                            }),
                        TextInput::make('quantity_needed')
                            ->label('Jumlah Diminta')
                            ->disabled()
                            ->dehydrated(false)
                            ->suffix(fn (?StockProcurement $record): string => $record?->materialStock?->material?->unit?->code ?? ''),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }
}
