<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Pengguna')
                    ->description('Akun untuk masuk ke panel admin.')
                    ->icon(Heroicon::OutlinedUser)
                    ->iconColor('primary')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Section::make('Hak Akses')
                    ->description('Pilih peran. Sidebar dan menu akan menyesuaikan tugas masing-masing.')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->iconColor('primary')
                    ->schema([
                        Select::make('roles')
                            ->label('Peran')
                            ->relationship(
                                'roles',
                                'name',
                                fn (Builder $query): Builder => $query->where('name', '!=', 'super_admin'),
                            )
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->optionsLimit(50)
                            ->helperText('Menu dan izin mengikuti role yang dipilih. Kelola role di Akses → Role.'),
                    ]),
            ]);
    }
}
