<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\StockProcurement;
use Illuminate\Auth\Access\HandlesAuthorization;

class StockProcurementPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:StockProcurement');
    }

    public function view(AuthUser $authUser, StockProcurement $stockProcurement): bool
    {
        return $authUser->can('View:StockProcurement');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:StockProcurement');
    }

    public function update(AuthUser $authUser, StockProcurement $stockProcurement): bool
    {
        return $authUser->can('Update:StockProcurement');
    }

    public function delete(AuthUser $authUser, StockProcurement $stockProcurement): bool
    {
        return $authUser->can('Delete:StockProcurement');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:StockProcurement');
    }

    public function restore(AuthUser $authUser, StockProcurement $stockProcurement): bool
    {
        return $authUser->can('Restore:StockProcurement');
    }

    public function forceDelete(AuthUser $authUser, StockProcurement $stockProcurement): bool
    {
        return $authUser->can('ForceDelete:StockProcurement');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:StockProcurement');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:StockProcurement');
    }

    public function replicate(AuthUser $authUser, StockProcurement $stockProcurement): bool
    {
        return $authUser->can('Replicate:StockProcurement');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:StockProcurement');
    }

}