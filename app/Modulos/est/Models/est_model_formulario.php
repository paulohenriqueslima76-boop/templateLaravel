<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\BaseForm;
use App\Modulos\Base\ModelBase;
use App\Modulos\Base\TemControllerDeTela;
use App\Observers\TelaObserver;
use Database\Factories\FormularioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Formulário de uma tela de gerenciamento, para cadastrar e alterar registros da tabela.
 *
 * @property int $id
 * @property int $gerenciamento_id
 * @property string $nome
 * @property string $nome_fisico Sempre em caixa alta.
 * @property int $quantidade_colunas
 * @property string $controller Classe filha de BaseForm.
 */
#[Fillable(['gerenciamento_id', 'nome', 'nome_fisico', 'quantidade_colunas', 'controller'])]
#[ObservedBy(TelaObserver::class)]
#[Table('est_formulario')]
#[UseFactory(FormularioFactory::class)]
class est_model_formulario extends ModelBase
{
    /** @use HasFactory<FormularioFactory> */
    use CentralConnection, HasFactory, TemControllerDeTela;

    protected array $camposDeTraducao = ['nome'];

    /**
     * @return BelongsTo<est_model_gerenciamento, $this>
     */
    public function gerenciamento(): BelongsTo
    {
        return $this->belongsTo(est_model_gerenciamento::class, 'gerenciamento_id');
    }

    /**
     * @return HasMany<est_model_formulario_campo, $this>
     */
    public function componentes(): HasMany
    {
        return $this->hasMany(est_model_formulario_campo::class, 'formulario_id')->orderBy('ordem')->orderBy('id');
    }

    /**
     * @return HasMany<est_model_formulario_tab, $this>
     */
    public function tabs(): HasMany
    {
        return $this->hasMany(est_model_formulario_tab::class, 'formulario_id')->orderBy('ordem')->orderBy('id');
    }

    /**
     * @return HasMany<est_model_formulario_grupo_campo, $this>
     */
    public function gruposDeCampo(): HasMany
    {
        return $this->hasMany(est_model_formulario_grupo_campo::class, 'formulario_id')->orderBy('ordem')->orderBy('id');
    }

    /**
     * @return HasMany<est_model_formulario_botao, $this>
     */
    public function botoes(): HasMany
    {
        return $this->hasMany(est_model_formulario_botao::class, 'formulario_id')->orderBy('ordem')->orderBy('id');
    }

    /**
     * Grupos de botões.
     *
     * @return HasMany<est_model_formulario_grupo_botao, $this>
     */
    public function grupos(): HasMany
    {
        return $this->hasMany(est_model_formulario_grupo_botao::class, 'formulario_id')->orderBy('ordem')->orderBy('id');
    }

    public function baseDoController(): string
    {
        return BaseForm::class;
    }

    public function siglaDaPasta(): string
    {
        return $this->gerenciamento->tabela->sigla;
    }

    public function tipoDePasta(): string
    {
        return 'Formularios';
    }

    protected function nomeBaseDoController(): string
    {
        return "{$this->gerenciamento->tabela->sigla}_form_".self::parteDoNome("{$this->gerenciamento->nome}_{$this->nome_fisico}");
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
            'quantidade_colunas' => 'integer',
        ];
    }
}
