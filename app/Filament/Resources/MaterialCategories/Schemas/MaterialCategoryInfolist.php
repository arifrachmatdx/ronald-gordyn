<?php

namespace App\Filament\Resources\MaterialCategories\Schemas;

use App\Support\MaterialCategoryFields;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MaterialCategoryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Kategori')
                    ->schema([
                        TextEntry::make('name')
                            ->label('Nama Kategori'),
                        TextEntry::make('slug')
                            ->label('Slug')
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('description')
                            ->label('Deskripsi')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        IconEntry::make('is_active')
                            ->label('Status')
                            ->boolean(),
                        TextEntry::make('materials_count')
                            ->label('Jumlah Material')
                            ->counts('materials')
                            ->badge()
                            ->color('primary'),
                        TextEntry::make('sub_categories_count')
                            ->label('Jumlah Sub-kategori')
                            ->counts('subCategories')
                            ->badge()
                            ->color('warning'),
                        TextEntry::make('created_at')
                            ->label('Dibuat')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('updated_at')
                            ->label('Diperbarui')
                            ->dateTime()
                            ->placeholder('-'),
                    ])
                    ->columns(2),
                Section::make('Spesifikasi Bahan')
                    ->schema([
                        TextEntry::make('enabled_fields')
                            ->label('Spesifikasi aktif')
                            ->badge()
                            ->color('warning')
                            ->formatStateUsing(fn (?string $state): string => MaterialCategoryFields::LABELS[$state] ?? ($state ?? 'Tidak ada'))
                            ->placeholder('Tidak ada'),
                    ]),
            ]);
    }
}
