<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\CreateRole as ShieldCreateRole;
use Spatie\Permission\PermissionRegistrar;

class CreateRole extends ShieldCreateRole
{
    protected static string $resource = RoleResource::class;

    protected function afterCreate(): void
    {
        parent::afterCreate();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
