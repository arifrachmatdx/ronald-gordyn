<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CustomOrderReport;
use Illuminate\Foundation\Auth\User as AuthUser;
use Illuminate\Auth\Access\HandlesAuthorization;

class CustomOrderReportPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CustomOrderReport');
    }

    public function view(AuthUser $authUser, CustomOrderReport $customOrderReport): bool
    {
        return $authUser->can('View:CustomOrderReport');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CustomOrderReport');
    }

    public function update(AuthUser $authUser, CustomOrderReport $customOrderReport): bool
    {
        return $authUser->can('Update:CustomOrderReport');
    }

    public function delete(AuthUser $authUser, CustomOrderReport $customOrderReport): bool
    {
        return $authUser->can('Delete:CustomOrderReport');
    }
}
