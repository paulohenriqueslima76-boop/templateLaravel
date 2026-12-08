<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Enums\Destino;
use App\Modulos\Base\BaseGerenciamento;
use App\Modulos\Base\ModelBase;
use App\Modulos\Base\TemControllerDeTela;
use App\Observers\TelaObserver;
use Database\Factories\GerenciamentoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Uma tela de data grid de uma tabela.
 *
 * @property int $id
 * @property int $tabela_id
 * @property string $nome
 * @property string $titulo Título da tela.
 * @property string $controller Classe filha de BaseGerenciamento.
 */
#[Fillable(['tabela_id', 'nome', 'titulo', 'controller'])]
#[ObservedBy(TelaObserver::class)]
#[Table('est_gerenciamento')]
#[UseFactory(GerenciamentoFactory::class)]
class est_model_gerenciamento extends ModelBase
{
    /** @use HasFactory<GerenciamentoFactory> */
    use CentralConnection, HasFactory, TemControllerDeTela;

    protected array $camposDeTraducao = ['titulo'];

    /**
     * @return BelongsTo<est_model_tabela, $this>
     */
    public function tabela(): BelongsTo
    {
        return $this->belongsTo(est_model_tabela::class, 'tabela_id');
    }

    /**
     * Colunas da tela, na ordem de exibição.
     *
     * @return HasMany<est_model_gerenciamento_campo, $this>
     */
    public function campos(): HasMany
    {
        return $this->hasMany(est_model_gerenciamento_campo::class, 'gerenciamento_id')->orderBy('ordem')->orderBy('id');
    }

    /**
     * @return HasMany<est_model_gerenciamento_botao, $this>
     */
    public function botoes(): HasMany
    {
        return $this->hasMany(est_model_gerenciamento_botao::class, 'gerenciamento_id')->orderBy('ordem')->orderBy('id');
    }

    /**
     * @return HasMany<est_model_gerenciamento_grupo_botao, $this>
     */
    public function grupos(): HasMany
    {
        return $this->hasMany(est_model_gerenciamento_grupo_botao::class, 'gerenciamento_id')->orderBy('ordem')->orderBy('id');
    }

    /**
     * Campos oferecidos nos filtros.
     *
     * @return HasMany<est_model_gerenciamento_filtro, $this>
     */
    public function filtros(): HasMany
    {
        return $this->hasMany(est_model_gerenciamento_filtro::class, 'gerenciamento_id')->orderBy('ordem')->orderBy('id');
    }

    /**
     * @return HasMany<est_model_formulario, $this>
     */
    public function formularios(): HasMany
    {
        return $this->hasMany(est_model_formulario::class, 'gerenciamento_id');
    }

    /**
     * Atalhos para a tela dentro dos módulos.
     *
     * @return HasMany<est_model_gerenciamento_icone, $this>
     */
    public function icones(): HasMany
    {
        return $this->hasMany(est_model_gerenciamento_icone::class, 'gerenciamento_id');
    }

    public function baseDoController(): string
    {
        return BaseGerenciamento::class;
    }

    public function siglaDaPasta(): string
    {
        return $this->tabela->sigla;
    }

    public function tipoDePasta(): string
    {
        return 'Gerenciamentos';
    }

    protected function nomeBaseDoController(): string
    {
        return "{$this->tabela->sigla}_gerenciamento_".self::parteDoNome($this->nome);
    }

    /**
     * Por que a tela não pode ser aberta no contexto atual (painel central ou
     * empresa); nulo quando ela está pronta.
     */
    public function motivoIndisponivel(): ?string
    {
        $destinos = tenancy()->initialized ? Destino::visiveisNosClientes() : Destino::visiveisNoPai();

        if (! in_array($this->tabela->destino, $destinos, true)) {
            return tenancy()->initialized ? 'Esta tabela existe só no banco pai.' : 'Esta tabela existe só nas empresas: abra pelo painel de uma delas.';
        }

        $classe = $this->tabela->classeDoModel();

        if (! class_exists($classe)) {
            return 'Gere os arquivos da tabela.';
        }

        $model = new $classe;

        return $model->getConnection()->getSchemaBuilder()->hasTable($model->getTable())
            ? null
            : 'Rode a migration da tabela.';
    }
}
