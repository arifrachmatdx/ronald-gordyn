<?php

namespace App\Filament\Resources\Units\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Satuan')
                    ->description('Satuan hitung untuk stok bahan.')
                    ->icon(Heroicon::OutlinedScale)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Satuan')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->label('Kode Singkat')
                            ->helperText('Ditampilkan di samping angka stok.')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->alphaDash(),
                        Textarea::make('description')
                            ->label('Keterangan')
                            ->rows(3)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->inline(false),
                    ])
                    ->columns(2),
            ]);
    }
}
