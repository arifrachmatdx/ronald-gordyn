<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pelanggan')
                    ->schema([
                        TextEntry::make('code')
                            ->label('Kode')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('name')
                            ->label('Nama Pelanggan')
                            ->weight('bold'),
                        TextEntry::make('phone')
                            ->label('Telepon')
                            ->icon('heroicon-m-phone')
                            ->placeholder('-'),
                        TextEntry::make('email')
                            ->label('Email')
                            ->icon('heroicon-m-envelope')
                            ->placeholder('-'),
                        IconEntry::make('is_active')
                            ->label('Status')
                            ->boolean(),
                    ])
                    ->columns(2),
                Section::make('Alamat')
                    ->schema([
                        TextEntry::make('address')
                            ->label('Alamat Lengkap')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('city')
                            ->label('Kota')
                            ->placeholder('-'),
                        TextEntry::make('province')
                            ->label('Provinsi')
                            ->placeholder('-'),
                        TextEntry::make('postal_code')
                            ->label('Kode Pos')
                            ->placeholder('-'),
                    ])
                    ->columns(3),
                Section::make('Catatan')
                    ->schema([
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('created_at')
                            ->label('Terdaftar')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('updated_at')
                            ->label('Diperbarui')
                            ->dateTime()
                            ->placeholder('-'),
                    ])
                    ->columns(2),
            ]);
    }
}
