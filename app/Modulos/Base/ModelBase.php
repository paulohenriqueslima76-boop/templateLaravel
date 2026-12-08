<?php

declare(strict_types=1);

namespace App\Modulos\Base;

use BackedEnum;
use DateTimeInterface;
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
     *
     * @param  list<string>|null  $campos  Colunas a usar; por padrão, as do model.
     */
    public function traducao(?array $campos = null): string
    {
        $texto = collect($campos ?? $this->camposDeTraducao)
            ->map(function (string $campo): string {
                $valor = $this->getAttribute($campo);

                if ($valor instanceof DateTimeInterface) {
                    return $valor->format($valor->format('His') === '000000' ? 'd/m/Y' : 'd/m/Y H:i');
                }

                return (string) ($valor instanceof BackedEnum ? $valor->value : $valor);
            })
            ->filter(fn (string $valor): bool => $valor !== '')
            ->implode(' - ');

        return $texto !== '' ? $texto : (string) $this->getKey();
    }
}
