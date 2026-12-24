<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MaterialSubCategory;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MaterialSubCategoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MaterialSubCategory');
    }

    public function view(AuthUser $authUser, MaterialSubCategory $materialSubCategory): bool
    {
        return $authUser->can('View:MaterialSubCategory');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MaterialSubCategory');
    }

    public function update(AuthUser $authUser, MaterialSubCategory $materialSubCategory): bool
    {
        return $authUser->can('Update:MaterialSubCategory');
    }

    public function delete(AuthUser $authUser, MaterialSubCategory $materialSubCategory): bool
    {
        return $authUser->can('Delete:MaterialSubCategory');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MaterialSubCategory');
    }

    public function restore(AuthUser $authUser, MaterialSubCategory $materialSubCategory): bool
    {
        return $authUser->can('Restore:MaterialSubCategory');
    }

    public function forceDelete(AuthUser $authUser, MaterialSubCategory $materialSubCategory): bool
    {
        return $authUser->can('ForceDelete:MaterialSubCategory');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MaterialSubCategory');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MaterialSubCategory');
    }

    public function replicate(AuthUser $authUser, MaterialSubCategory $materialSubCategory): bool
    {
        return $authUser->can('Replicate:MaterialSubCategory');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MaterialSubCategory');
    }
}
