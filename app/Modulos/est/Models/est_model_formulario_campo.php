<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\ModelBase;
use App\Enums\TipoComponente;
use Database\Factories\ComponenteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Componente de um formulário, ligado a um campo da tabela.
 *
 * @property int $id
 * @property int $formulario_id
 * @property int $campo_id
 * @property int|null $tab_id Só quando não está em um grupo.
 * @property int|null $grupo_campo_id
 * @property TipoComponente $tipo
 * @property string $nome Rótulo exibido.
 * @property int $ordem
 * @property string|null $mascara
 * @property bool $obrigatorio
 * @property bool $somente_leitura
 * @property bool $invisivel
 */
#[Fillable(['formulario_id', 'campo_id', 'tab_id', 'grupo_campo_id', 'tipo', 'nome', 'ordem', 'mascara', 'obrigatorio', 'somente_leitura', 'invisivel'])]
#[Table('est_formulario_campo')]
#[UseFactory(ComponenteFactory::class)]
class est_model_formulario_campo extends ModelBase
{
    /** @use HasFactory<ComponenteFactory> */
    use CentralConnection, HasFactory;

    protected array $camposDeTraducao = ['nome'];

    /**
     * @return BelongsTo<est_model_formulario, $this>
     */
    public function formulario(): BelongsTo
    {
        return $this->belongsTo(est_model_formulario::class, 'formulario_id');
    }

    /**
     * @return BelongsTo<est_model_campo, $this>
     */
    public function campo(): BelongsTo
    {
        return $this->belongsTo(est_model_campo::class, 'campo_id');
    }

    /**
     * @return BelongsTo<est_model_formulario_tab, $this>
     */
    public function tab(): BelongsTo
    {
        return $this->belongsTo(est_model_formulario_tab::class, 'tab_id');
    }

    /**
     * @return BelongsTo<est_model_formulario_grupo_campo, $this>
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(est_model_formulario_grupo_campo::class, 'grupo_campo_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoComponente::class,
            'ordem' => 'integer',
            'obrigatorio' => 'boolean',
            'somente_leitura' => 'boolean',
            'invisivel' => 'boolean',
        ];
    }
}
