<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ProcurementReport;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProcurementReportPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProcurementReport');
    }

    public function view(AuthUser $authUser, ProcurementReport $procurementReport): bool
    {
        return $authUser->can('View:ProcurementReport');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProcurementReport');
    }

    public function update(AuthUser $authUser, ProcurementReport $procurementReport): bool
    {
        return $authUser->can('Update:ProcurementReport');
    }

    public function delete(AuthUser $authUser, ProcurementReport $procurementReport): bool
    {
        return $authUser->can('Delete:ProcurementReport');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ProcurementReport');
    }

    public function restore(AuthUser $authUser, ProcurementReport $procurementReport): bool
    {
        return $authUser->can('Restore:ProcurementReport');
    }

    public function forceDelete(AuthUser $authUser, ProcurementReport $procurementReport): bool
    {
        return $authUser->can('ForceDelete:ProcurementReport');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProcurementReport');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProcurementReport');
    }

    public function replicate(AuthUser $authUser, ProcurementReport $procurementReport): bool
    {
        return $authUser->can('Replicate:ProcurementReport');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProcurementReport');
    }

}