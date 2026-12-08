<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\ModelBase;
use Database\Factories\GrupoBotaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Botão que abre uma lista com outros botões. Um grupo não contém outro grupo.
 *
 * @property int $id
 * @property int $gerenciamento_id
 * @property string $nome
 * @property string $cor
 * @property int $ordem
 */
#[Fillable(['gerenciamento_id', 'nome', 'cor', 'ordem'])]
#[Table('est_gerenciamento_grupo_botao')]
#[UseFactory(GrupoBotaoFactory::class)]
class est_model_gerenciamento_grupo_botao extends ModelBase
{
    /** @use HasFactory<GrupoBotaoFactory> */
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
     * @return HasMany<est_model_gerenciamento_botao, $this>
     */
    public function botoes(): HasMany
    {
        return $this->hasMany(est_model_gerenciamento_botao::class, 'grupo_botao_id');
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
