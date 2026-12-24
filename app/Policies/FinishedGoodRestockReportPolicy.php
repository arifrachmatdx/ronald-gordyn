<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FinishedGoodRestockReport;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class FinishedGoodRestockReportPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:FinishedGoodRestockReport');
    }

    public function view(AuthUser $authUser, FinishedGoodRestockReport $finishedGoodRestockReport): bool
    {
        return $authUser->can('View:FinishedGoodRestockReport');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:FinishedGoodRestockReport');
    }

    public function update(AuthUser $authUser, FinishedGoodRestockReport $finishedGoodRestockReport): bool
    {
        return $authUser->can('Update:FinishedGoodRestockReport');
    }

    public function delete(AuthUser $authUser, FinishedGoodRestockReport $finishedGoodRestockReport): bool
    {
        return $authUser->can('Delete:FinishedGoodRestockReport');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:FinishedGoodRestockReport');
    }
}
