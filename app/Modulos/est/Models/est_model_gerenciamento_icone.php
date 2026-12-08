<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\ModelBase;
use Database\Factories\GerenciamentoIconeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Atalho para uma tela de gerenciamento dentro de um módulo.
 *
 * @property int $id
 * @property int $gerenciamento_id
 * @property int $modulo_id
 * @property string $nome
 * @property string $icone
 * @property string $cor
 */
#[Fillable(['gerenciamento_id', 'modulo_id', 'nome', 'icone', 'cor'])]
#[Table('est_gerenciamento_icone')]
#[UseFactory(GerenciamentoIconeFactory::class)]
class est_model_gerenciamento_icone extends ModelBase
{
    /** @use HasFactory<GerenciamentoIconeFactory> */
    use CentralConnection, HasFactory;

    protected array $camposDeTraducao = ['nome'];

    /**
     * @return BelongsTo<est_model_gerenciamento, $this>
     */
    public function gerenciamento(): BelongsTo
    {
        return $this->belongsTo(est_model_gerenciamento::class, 'gerenciamento_id');
    }

    /**
     * @return BelongsTo<est_model_modulo, $this>
     */
    public function modulo(): BelongsTo
    {
        return $this->belongsTo(est_model_modulo::class, 'modulo_id');
    }
}
