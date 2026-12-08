<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\ModelBase;
use Database\Factories\GerenciamentoCampoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Uma coluna de uma tela de gerenciamento.
 *
 * @property int $id
 * @property int $gerenciamento_id
 * @property int $campo_id
 * @property int $ordem
 * @property bool $pesquisavel
 * @property bool $ordenavel
 */
#[Fillable(['gerenciamento_id', 'campo_id', 'ordem', 'pesquisavel', 'ordenavel'])]
#[Table('est_gerenciamento_campo')]
#[UseFactory(GerenciamentoCampoFactory::class)]
class est_model_gerenciamento_campo extends ModelBase
{
    /** @use HasFactory<GerenciamentoCampoFactory> */
    use CentralConnection, HasFactory;

    protected array $camposDeTraducao = ['campo_id'];

    /**
     * @return BelongsTo<est_model_gerenciamento, $this>
     */
    public function gerenciamento(): BelongsTo
    {
        return $this->belongsTo(est_model_gerenciamento::class, 'gerenciamento_id');
    }

    /**
     * @return BelongsTo<est_model_campo, $this>
     */
    public function campo(): BelongsTo
    {
        return $this->belongsTo(est_model_campo::class, 'campo_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ordem' => 'integer',
            'pesquisavel' => 'boolean',
            'ordenavel' => 'boolean',
        ];
    }
}
