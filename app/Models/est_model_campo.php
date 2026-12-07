<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TipoCampo;
use App\Observers\CampoObserver;
use Database\Factories\CampoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Um campo de uma tabela cadastrada em est_tabela.
 *
 * @property int $id
 * @property int $tabela_id
 * @property string $titulo
 * @property string $nome
 * @property string $nome_fisico Nome da coluna no banco, sempre em caixa alta.
 * @property TipoCampo $tipo
 * @property string|null $texto_ajuda
 * @property int|null $tabela_ligacao_id Tabela referenciada, quando é chave estrangeira.
 * @property int|null $campo_ligacao_id Campo referenciado; nulo liga pelo id.
 * @property int|null $ordem_traducao Posição na tradução da tabela; nulo se não faz parte.
 */
#[Fillable(['tabela_id', 'titulo', 'nome', 'nome_fisico', 'tipo', 'texto_ajuda', 'tabela_ligacao_id', 'campo_ligacao_id', 'ordem_traducao'])]
#[ObservedBy(CampoObserver::class)]
#[Table('est_campo')]
#[UseFactory(CampoFactory::class)]
class est_model_campo extends ModelBase
{
    /** @use HasFactory<CampoFactory> */
    use CentralConnection, HasFactory;

    /**
     * Colunas que toda tabela gerada já tem.
     *
     * @var list<string>
     */
    public const NOMES_RESERVADOS = ['ID', 'CREATED_AT', 'UPDATED_AT'];

    protected array $camposDeTraducao = ['titulo'];

    /**
     * @return BelongsTo<est_model_tabela, $this>
     */
    public function tabela(): BelongsTo
    {
        return $this->belongsTo(est_model_tabela::class, 'tabela_id');
    }

    /**
     * @return BelongsTo<est_model_tabela, $this>
     */
    public function tabelaLigacao(): BelongsTo
    {
        return $this->belongsTo(est_model_tabela::class, 'tabela_ligacao_id');
    }

    /**
     * @return BelongsTo<est_model_campo, $this>
     */
    public function campoLigacao(): BelongsTo
    {
        return $this->belongsTo(est_model_campo::class, 'campo_ligacao_id');
    }

    /**
     * Nome da coluna como existe no banco: as tabelas do próprio sistema usam
     * minúsculas; as geradas, o nome físico em caixa alta.
     */
    public function coluna(): string
    {
        return $this->tabela->padrao ? mb_strtolower($this->nome_fisico) : $this->nome_fisico;
    }

    /**
     * Tipo da coluna no banco: uma chave estrangeira tem o mesmo tipo da coluna
     * que ela referencia.
     */
    public function tipoEfetivo(): TipoCampo
    {
        if ($this->tabela_ligacao_id === null) {
            return $this->tipo;
        }

        return $this->campoLigacao?->tipo ?? TipoCampo::UnsignedBigInteger;
    }

    /**
     * @return Attribute<string, string>
     */
    protected function nomeFisico(): Attribute
    {
        return Attribute::set(fn (string $value): string => mb_strtoupper($value));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoCampo::class,
            'ordem_traducao' => 'integer',
        ];
    }
}
