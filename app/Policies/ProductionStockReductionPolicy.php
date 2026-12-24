<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ProductionStockReduction;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProductionStockReductionPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ProductionStockReduction');
    }

    public function view(AuthUser $authUser, ProductionStockReduction $productionStockReduction): bool
    {
        return $authUser->can('View:ProductionStockReduction');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ProductionStockReduction');
    }

    public function update(AuthUser $authUser, ProductionStockReduction $productionStockReduction): bool
    {
        return $authUser->can('Update:ProductionStockReduction');
    }

    public function delete(AuthUser $authUser, ProductionStockReduction $productionStockReduction): bool
    {
        return $authUser->can('Delete:ProductionStockReduction');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ProductionStockReduction');
    }

    public function restore(AuthUser $authUser, ProductionStockReduction $productionStockReduction): bool
    {
        return $authUser->can('Restore:ProductionStockReduction');
    }

    public function forceDelete(AuthUser $authUser, ProductionStockReduction $productionStockReduction): bool
    {
        return $authUser->can('ForceDelete:ProductionStockReduction');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ProductionStockReduction');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ProductionStockReduction');
    }

    public function replicate(AuthUser $authUser, ProductionStockReduction $productionStockReduction): bool
    {
        return $authUser->can('Replicate:ProductionStockReduction');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ProductionStockReduction');
    }

}