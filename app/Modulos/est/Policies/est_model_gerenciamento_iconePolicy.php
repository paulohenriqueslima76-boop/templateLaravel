<?php

declare(strict_types=1);

namespace App\Modulos\est\Policies;

use App\Modulos\est\Models\est_model_gerenciamento_icone;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class est_model_gerenciamento_iconePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EstModelGerenciamentoIcone');
    }

    public function view(AuthUser $authUser, est_model_gerenciamento_icone $estModelGerenciamentoIcone): bool
    {
        return $authUser->can('View:EstModelGerenciamentoIcone');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EstModelGerenciamentoIcone');
    }

    public function update(AuthUser $authUser, est_model_gerenciamento_icone $estModelGerenciamentoIcone): bool
    {
        return $authUser->can('Update:EstModelGerenciamentoIcone');
    }

    public function delete(AuthUser $authUser, est_model_gerenciamento_icone $estModelGerenciamentoIcone): bool
    {
        return $authUser->can('Delete:EstModelGerenciamentoIcone');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EstModelGerenciamentoIcone');
    }

    public function restore(AuthUser $authUser, est_model_gerenciamento_icone $estModelGerenciamentoIcone): bool
    {
        return $authUser->can('Restore:EstModelGerenciamentoIcone');
    }

    public function forceDelete(AuthUser $authUser, est_model_gerenciamento_icone $estModelGerenciamentoIcone): bool
    {
        return $authUser->can('ForceDelete:EstModelGerenciamentoIcone');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EstModelGerenciamentoIcone');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EstModelGerenciamentoIcone');
    }

    public function replicate(AuthUser $authUser, est_model_gerenciamento_icone $estModelGerenciamentoIcone): bool
    {
        return $authUser->can('Replicate:EstModelGerenciamentoIcone');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EstModelGerenciamentoIcone');
    }
}
