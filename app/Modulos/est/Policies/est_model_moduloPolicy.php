<?php

declare(strict_types=1);

namespace App\Modulos\est\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Modulos\est\Models\est_model_modulo;
use Illuminate\Auth\Access\HandlesAuthorization;

class est_model_moduloPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EstModelModulo');
    }

    public function view(AuthUser $authUser, est_model_modulo $estModelModulo): bool
    {
        return $authUser->can('View:EstModelModulo');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EstModelModulo');
    }

    public function update(AuthUser $authUser, est_model_modulo $estModelModulo): bool
    {
        return $authUser->can('Update:EstModelModulo');
    }

    public function delete(AuthUser $authUser, est_model_modulo $estModelModulo): bool
    {
        return $authUser->can('Delete:EstModelModulo');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EstModelModulo');
    }

    public function restore(AuthUser $authUser, est_model_modulo $estModelModulo): bool
    {
        return $authUser->can('Restore:EstModelModulo');
    }

    public function forceDelete(AuthUser $authUser, est_model_modulo $estModelModulo): bool
    {
        return $authUser->can('ForceDelete:EstModelModulo');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EstModelModulo');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EstModelModulo');
    }

    public function replicate(AuthUser $authUser, est_model_modulo $estModelModulo): bool
    {
        return $authUser->can('Replicate:EstModelModulo');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EstModelModulo');
    }

}