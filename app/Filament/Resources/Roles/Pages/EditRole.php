<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole as ShieldEditRole;
use Filament\Notifications\Notification;
use Spatie\Permission\PermissionRegistrar;

class EditRole extends ShieldEditRole
{
    protected static string $resource = RoleResource::class;

    protected function afterSave(): void
    {
        parent::afterSave();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Notification::make()
            ->title('Permission Role disimpan')
            ->body('Sidebar dan akses menu akan menyesuaikan permission yang dipilih. Pengguna mungkin perlu login ulang.')
            ->success()
            ->send();
    }
}
