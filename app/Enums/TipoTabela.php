<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TipoTabela: string implements HasLabel
{
    case Cadastro = 'cadastro';
    case Ligacao = 'ligacao';
    case Lista = 'lista';
    case Conteudo = 'conteudo';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cadastro => 'Cadastro',
            self::Ligacao => 'Ligação',
            self::Lista => 'Lista',
            self::Conteudo => 'Conteúdo',
        };
    }
}
