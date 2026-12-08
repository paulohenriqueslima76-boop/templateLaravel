<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\ModelBase;
use Database\Factories\GrupoBotaoFormularioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Grupo de botões de um formulário. Um grupo não contém outro grupo.
 *
 * @property int $id
 * @property int $formulario_id
 * @property string $nome
 * @property string $cor
 * @property int $ordem
 */
#[Fillable(['formulario_id', 'nome', 'cor', 'ordem'])]
#[Table('est_formulario_grupo_botao')]
#[UseFactory(GrupoBotaoFormularioFactory::class)]
class est_model_formulario_grupo_botao extends ModelBase
{
    /** @use HasFactory<GrupoBotaoFormularioFactory> */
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
     * @return HasMany<est_model_formulario_botao, $this>
     */
    public function botoes(): HasMany
    {
        return $this->hasMany(est_model_formulario_botao::class, 'grupo_botao_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
        ];
    }
}
