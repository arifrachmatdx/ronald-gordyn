<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pelanggan')
                    ->description('Data kontak untuk pesanan gorden.')
                    ->icon(Heroicon::OutlinedUser)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Pelanggan')
                            ->helperText('Bisa diisi manual, atau otomatis saat dibuat dari pesanan.')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('name')
                            ->label('Nama Pelanggan')
                            ->required()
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
                            ->label('Alamat Lengkap')
                            ->rows(2)
                            ->columnSpanFull(),
                        TextInput::make('city')
                            ->label('Kota')
                            ->maxLength(255),
                        TextInput::make('province')
                            ->label('Provinsi')
                            ->maxLength(255),
                        TextInput::make('postal_code')
                            ->label('Kode Pos')
                            ->maxLength(255),
                    ])
                    ->columns(3),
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
                            ->helperText('Nonaktifkan jika pelanggan sudah tidak bertransaksi.')
                            ->default(true)
                            ->inline(false),
                    ]),
            ]);
    }
}
