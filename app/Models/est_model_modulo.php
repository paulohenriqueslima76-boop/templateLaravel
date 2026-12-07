<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Destino;
use App\Observers\ModuloObserver;
use Database\Factories\ModuloFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Um módulo do sistema, exibido como grupo no menu lateral.
 *
 * A tabela existe somente no banco pai (CentralConnection). O painel das
 * empresas lê dela os módulos destinados a clientes.
 *
 * @property int $id
 * @property string $nome
 * @property string $sigla
 * @property string|null $descricao
 * @property string $icone
 * @property string $cor
 * @property Destino $destino
 * @property bool $padrao Módulo do próprio sistema, que não pode ser excluído.
 */
#[Fillable(['nome', 'sigla', 'descricao', 'icone', 'cor', 'destino'])]
#[ObservedBy(ModuloObserver::class)]
#[Table('est_modulo')]
#[UseFactory(ModuloFactory::class)]
class est_model_modulo extends ModelBase
{
    /** @use HasFactory<ModuloFactory> */
    use CentralConnection, HasFactory;

    public const SIGLA_ESTRUTURA = 'EST';

    public const SIGLA_OPERACIONAL = 'OPE';

    protected array $camposDeTraducao = ['nome'];

    /**
     * Módulos do painel em uso: no central, os destinados ao banco pai; no de uma
     * empresa, os destinados a clientes.
     *
     * @param  Builder<est_model_modulo>  $query
     */
    #[Scope]
    protected function visiveisNoContexto(Builder $query): void
    {
        $query->whereIn('destino', tenancy()->initialized
            ? Destino::visiveisNosClientes()
            : Destino::visiveisNoPai());
    }

    /**
     * @return Attribute<string, string>
     */
    protected function sigla(): Attribute
    {
        return Attribute::set(fn (string $value): string => mb_strtoupper($value));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'destino' => Destino::class,
            'padrao' => 'boolean',
        ];
    }
}
