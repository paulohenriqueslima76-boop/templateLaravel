<?php

declare(strict_types=1);

namespace App\Models;

use BackedEnum;
use Illuminate\Database\Eloquent\Model;

/**
 * Base dos models das tabelas do sistema (padrão {sigla}_model_{nome}).
 * Métodos comuns entre eles ficam aqui.
 */
abstract class ModelBase extends Model
{
    /**
     * Campos que representam um registro (aba Tradução do cadastro de tabelas).
     *
     * @var list<string>
     */
    protected array $camposDeTraducao = [];

    /**
     * Texto que identifica o registro para o usuário, no lugar do id.
     */
    public function traducao(): string
    {
        $texto = collect($this->camposDeTraducao)
            ->map(function (string $campo): string {
                $valor = $this->getAttribute($campo);

                return (string) ($valor instanceof BackedEnum ? $valor->value : $valor);
            })
            ->filter(fn (string $valor): bool => $valor !== '')
            ->implode(' - ');

        return $texto !== '' ? $texto : (string) $this->getKey();
    }
}
