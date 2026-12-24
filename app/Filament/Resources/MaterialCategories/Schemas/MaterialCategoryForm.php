<?php

namespace App\Filament\Resources\MaterialCategories\Schemas;

use App\Support\MaterialCategoryFields;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class MaterialCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Kategori')
                    ->description('Kelompokkan bahan agar spesifikasi dan kode konsisten.')
                    ->icon(Heroicon::OutlinedTag)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Kategori')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Set $set, ?string $state): void {
                                $set('slug', Str::slug($state ?? ''));
                            }),
                        TextInput::make('slug')
                            ->label('Kode Sistem')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->helperText('Terisi otomatis dari nama. Ubah hanya jika diperlukan.'),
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
                Section::make('Spesifikasi Bahan')
                    ->description('Centang field yang akan muncul saat menambah atau mengedit bahan.')
                    ->icon(Heroicon::OutlinedSwatch)
                    ->iconColor('primary')
                    ->schema([
                        CheckboxList::make('enabled_fields')
                            ->label('Spesifikasi')
                            ->options(MaterialCategoryFields::LABELS)
                            ->columns(2)
                            ->bulkToggleable()
                            ->helperText('Lebar selalu memakai satuan meter.')
                            ->default([]),
                    ]),
            ]);
    }
}
