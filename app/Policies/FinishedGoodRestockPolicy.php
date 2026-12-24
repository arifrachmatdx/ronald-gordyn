<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FinishedGoodRestock;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FinishedGoodRestockPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FinishedGoodRestock');
    }

    public function view(AuthUser $authUser, FinishedGoodRestock $finishedGoodRestock): bool
    {
        return $authUser->can('View:FinishedGoodRestock');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FinishedGoodRestock');
    }

    public function update(AuthUser $authUser, FinishedGoodRestock $finishedGoodRestock): bool
    {
        return $authUser->can('Update:FinishedGoodRestock');
    }

    public function delete(AuthUser $authUser, FinishedGoodRestock $finishedGoodRestock): bool
    {
        return $authUser->can('Delete:FinishedGoodRestock');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FinishedGoodRestock');
    }
}
