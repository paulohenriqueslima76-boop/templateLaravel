<?php

declare(strict_types=1);

namespace App\Filament;

use App\Actions\SincronizarPermissoes;
use BezhanSalleh\FilamentShield\FilamentShield;

/**
 * Põe as permissões das tabelas e formulários cadastrados na aba de permissões
 * personalizadas da tela de papéis do Shield.
 */
class ShieldDoSistema extends FilamentShield
{
    public function transformCustomPermissions(bool $localized = false): ?array
    {
        return [
            ...parent::transformCustomPermissions($localized) ?? [],
            ...app(SincronizarPermissoes::class)->doContexto(),
        ];
    }
}
