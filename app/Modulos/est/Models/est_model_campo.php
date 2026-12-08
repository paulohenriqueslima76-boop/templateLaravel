<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\ModelBase;
use App\Enums\TipoCampo;
use App\Enums\TipoComponente;
use App\Observers\CampoObserver;
use Database\Factories\CampoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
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
     * Componentes de formulário que usam este campo.
     *
     * @return HasMany<est_model_formulario_campo, $this>
     */
    public function componentes(): HasMany
    {
        return $this->hasMany(est_model_formulario_campo::class, 'campo_id');
    }

    /**
     * Um campo preenchido por um componente de senha é guardado cifrado e nunca
     * é exibido.
     */
    public function ehSenha(): bool
    {
        return $this->componentes->contains(fn (est_model_formulario_campo $componente): bool => $componente->tipo === TipoComponente::Senha);
    }

    /**
     * Model da tabela ligada; nulo se não é chave estrangeira ou se os arquivos
     * dela ainda não foram gerados.
     *
     * @return class-string<ModelBase>|null
     */
    public function modelLigado(): ?string
    {
        $classe = $this->tabelaLigacao?->classeDoModel();

        return $classe !== null && class_exists($classe) ? $classe : null;
    }

    /**
     * Coluna da tabela ligada que a chave estrangeira guarda.
     */
    public function chaveDeLigacao(): string
    {
        return $this->campoLigacao?->coluna() ?? 'id';
    }

    /**
     * Colunas que formam a tradução da tabela ligada.
     *
     * @return list<string>
     */
    public function colunasDaTraducaoLigada(): array
    {
        return $this->tabelaLigacao->camposDeTraducao()->with('tabela')->get()
            ->map(fn (self $campo): string => $campo->coluna())
            ->all();
    }

    /**
     * Chaves da tabela ligada cuja tradução contém o texto procurado.
     *
     * @return Builder<ModelBase>
     */
    public function ligadosComTexto(string $busca): Builder
    {
        $colunas = $this->colunasDaTraducaoLigada() ?: [$this->chaveDeLigacao()];

        return $this->modelLigado()::query()->where(function (Builder $query) use ($colunas, $busca): void {
            foreach ($colunas as $coluna) {
                $query->orWhere($coluna, 'like', "%{$busca}%");
            }
        });
    }

    /**
     * Opções de um combo desta chave estrangeira: valor guardado => tradução.
     *
     * @return array<array-key, string>
     */
    public function opcoesDeLigacao(string $busca = ''): array
    {
        if ($this->modelLigado() === null) {
            return [];
        }

        $query = $busca === '' ? $this->modelLigado()::query() : $this->ligadosComTexto($busca);

        return $this->mapearTraducoes($query->limit(50)->get())->all();
    }

    /**
     * Traduções dos valores informados, em uma única consulta.
     *
     * @param  iterable<mixed>  $valores
     * @return Collection<array-key, string>
     */
    public function traducoesDe(iterable $valores): Collection
    {
        if ($this->modelLigado() === null) {
            return new Collection;
        }

        return $this->mapearTraducoes($this->modelLigado()::query()->whereIn($this->chaveDeLigacao(), $valores)->get());
    }

    /**
     * @param  iterable<ModelBase>  $registros
     * @return Collection<array-key, string>
     */
    private function mapearTraducoes(iterable $registros): Collection
    {
        $chave = $this->chaveDeLigacao();
        // Lidas do cadastro, para que a aba Tradução valha sem gerar os arquivos de novo.
        $colunas = $this->colunasDaTraducaoLigada() ?: null;

        return Collection::make($registros)
            ->mapWithKeys(fn (ModelBase $registro): array => [$registro->getAttribute($chave) => $registro->traducao($colunas)]);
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
