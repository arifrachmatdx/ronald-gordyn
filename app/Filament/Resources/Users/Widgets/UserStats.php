<?php

namespace App\Filament\Resources\Users\Widgets;

use App\Filament\Widgets\ResourceBoardWidget;
use App\Models\User;
use Spatie\Permission\Models\Role;

class UserStats extends ResourceBoardWidget
{
    protected function getBoardTitle(): string
    {
        return 'Pengguna';
    }

    protected function getBoardDescription(): string
    {
        return 'Kelola akun yang bisa masuk ke panel. Peran menentukan menu yang terlihat.';
    }

    protected function getBoardCards(): array
    {
        return [
            [
                'label' => 'Total pengguna',
                'value' => User::query()->count(),
                'meta' => 'Semua akun',
                'tone' => 'primary',
            ],
            [
                'label' => 'Peran',
                'value' => Role::query()->count(),
                'meta' => 'Hak akses tersedia',
                'tone' => 'type',
            ],
        ];
    }
}
