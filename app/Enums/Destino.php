<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Onde um módulo é exibido, ou onde uma tabela é criada: no banco pai, no das
 * empresas (clientes) ou em ambos.
 */
enum Destino: string implements HasLabel
{
    case Pai = 'pai';
    case Clientes = 'clientes';
    case Ambos = 'ambos';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pai => 'Banco pai',
            self::Clientes => 'Clientes',
            self::Ambos => 'Ambos',
        };
    }

    /**
     * @return list<self>
     */
    public static function visiveisNoPai(): array
    {
        return [self::Pai, self::Ambos];
    }

    /**
     * @return list<self>
     */
    public static function visiveisNosClientes(): array
    {
        return [self::Clientes, self::Ambos];
    }
}
