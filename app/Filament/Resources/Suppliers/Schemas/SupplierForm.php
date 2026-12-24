<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Supplier')
                    ->description('Pemasok bahan untuk proses pengadaan.')
                    ->icon(Heroicon::OutlinedBuildingStorefront)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Supplier')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('name')
                            ->label('Nama Supplier')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('contact_person')
                            ->label('Nama Kontak (PIC)')
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label('Telepon / WhatsApp')
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Section::make('Alamat')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->iconColor('primary')
                    ->schema([
                        Textarea::make('address')
                            ->label('Alamat')
                            ->rows(2)
                            ->columnSpanFull(),
                        TextInput::make('city')
                            ->label('Kota')
                            ->maxLength(255),
                        TextInput::make('province')
                            ->label('Provinsi')
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Section::make('Lainnya')
                    ->icon(Heroicon::OutlinedInformationCircle)
                    ->iconColor('primary')
                    ->schema([
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(3)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label('Status Aktif')
                            ->helperText('Nonaktifkan jika supplier sudah tidak digunakan.')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
