<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Modulos\est\Models\est_model_modulo;

/**
 * Coloca um resource ou página dentro de um módulo no menu lateral.
 *
 * O item fica sem ícone próprio porque o Filament não permite ícone no grupo
 * (o módulo) e nos itens ao mesmo tempo.
 */
trait PertenceAoModulo
{
    abstract public static function siglaDoModulo(): string;

    public static function getNavigationGroup(): ?string
    {
        return est_model_modulo::query()->visiveisNoContexto()->where('sigla', static::siglaDoModulo())->value('nome');
    }

    public static function getNavigationIcon(): ?string
    {
        return null;
    }
}
