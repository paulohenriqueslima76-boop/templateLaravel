<?php

declare(strict_types=1);

namespace App\Modulos\est\Policies;

use App\Modulos\est\Models\est_model_formulario;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class est_model_formularioPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EstModelFormulario');
    }

    public function view(AuthUser $authUser, est_model_formulario $estModelFormulario): bool
    {
        return $authUser->can('View:EstModelFormulario');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EstModelFormulario');
    }

    public function update(AuthUser $authUser, est_model_formulario $estModelFormulario): bool
    {
        return $authUser->can('Update:EstModelFormulario');
    }

    public function delete(AuthUser $authUser, est_model_formulario $estModelFormulario): bool
    {
        return $authUser->can('Delete:EstModelFormulario');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EstModelFormulario');
    }

    public function restore(AuthUser $authUser, est_model_formulario $estModelFormulario): bool
    {
        return $authUser->can('Restore:EstModelFormulario');
    }

    public function forceDelete(AuthUser $authUser, est_model_formulario $estModelFormulario): bool
    {
        return $authUser->can('ForceDelete:EstModelFormulario');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EstModelFormulario');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EstModelFormulario');
    }

    public function replicate(AuthUser $authUser, est_model_formulario $estModelFormulario): bool
    {
        return $authUser->can('Replicate:EstModelFormulario');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EstModelFormulario');
    }
}
