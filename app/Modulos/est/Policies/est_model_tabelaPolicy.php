<?php

declare(strict_types=1);

namespace App\Modulos\est\Policies;

use App\Modulos\est\Models\est_model_tabela;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class est_model_tabelaPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EstModelTabela');
    }

    public function view(AuthUser $authUser, est_model_tabela $estModelTabela): bool
    {
        return $authUser->can('View:EstModelTabela');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EstModelTabela');
    }

    public function update(AuthUser $authUser, est_model_tabela $estModelTabela): bool
    {
        return $authUser->can('Update:EstModelTabela');
    }

    public function delete(AuthUser $authUser, est_model_tabela $estModelTabela): bool
    {
        return $authUser->can('Delete:EstModelTabela');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EstModelTabela');
    }

    public function restore(AuthUser $authUser, est_model_tabela $estModelTabela): bool
    {
        return $authUser->can('Restore:EstModelTabela');
    }

    public function forceDelete(AuthUser $authUser, est_model_tabela $estModelTabela): bool
    {
        return $authUser->can('ForceDelete:EstModelTabela');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EstModelTabela');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EstModelTabela');
    }

    public function replicate(AuthUser $authUser, est_model_tabela $estModelTabela): bool
    {
        return $authUser->can('Replicate:EstModelTabela');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EstModelTabela');
    }
}
