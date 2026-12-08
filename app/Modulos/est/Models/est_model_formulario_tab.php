<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\ModelBase;
use Database\Factories\FormularioTabFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Tab page de um formulário.
 *
 * @property int $id
 * @property int $formulario_id
 * @property string $nome
 * @property int $ordem
 */
#[Fillable(['formulario_id', 'nome', 'ordem'])]
#[Table('est_formulario_tab')]
#[UseFactory(FormularioTabFactory::class)]
class est_model_formulario_tab extends ModelBase
{
    /** @use HasFactory<FormularioTabFactory> */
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
        ];
    }
}
