<?php

declare(strict_types=1);

namespace App\Modulos\est\Policies;

use App\Modulos\est\Models\est_model_gerenciamento;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class est_model_gerenciamentoPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EstModelGerenciamento');
    }

    public function view(AuthUser $authUser, est_model_gerenciamento $estModelGerenciamento): bool
    {
        return $authUser->can('View:EstModelGerenciamento');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EstModelGerenciamento');
    }

    public function update(AuthUser $authUser, est_model_gerenciamento $estModelGerenciamento): bool
    {
        return $authUser->can('Update:EstModelGerenciamento');
    }

    public function delete(AuthUser $authUser, est_model_gerenciamento $estModelGerenciamento): bool
    {
        return $authUser->can('Delete:EstModelGerenciamento');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EstModelGerenciamento');
    }

    public function restore(AuthUser $authUser, est_model_gerenciamento $estModelGerenciamento): bool
    {
        return $authUser->can('Restore:EstModelGerenciamento');
    }

    public function forceDelete(AuthUser $authUser, est_model_gerenciamento $estModelGerenciamento): bool
    {
        return $authUser->can('ForceDelete:EstModelGerenciamento');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EstModelGerenciamento');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EstModelGerenciamento');
    }

    public function replicate(AuthUser $authUser, est_model_gerenciamento $estModelGerenciamento): bool
    {
        return $authUser->can('Replicate:EstModelGerenciamento');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EstModelGerenciamento');
    }
}
