<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FinishedGoodStock;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FinishedGoodStockPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FinishedGoodStock');
    }

    public function view(AuthUser $authUser, FinishedGoodStock $finishedGoodStock): bool
    {
        return $authUser->can('View:FinishedGoodStock');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FinishedGoodStock');
    }

    public function update(AuthUser $authUser, FinishedGoodStock $finishedGoodStock): bool
    {
        return $authUser->can('Update:FinishedGoodStock');
    }

    public function delete(AuthUser $authUser, FinishedGoodStock $finishedGoodStock): bool
    {
        return $authUser->can('Delete:FinishedGoodStock');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FinishedGoodStock');
    }
}
