<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\BotaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Botão do topo de uma tela de gerenciamento.
 *
 * @property int $id
 * @property int $gerenciamento_id
 * @property int|null $grupo_botao_id
 * @property string $nome
 * @property string $titulo
 * @property string $icone
 * @property string $cor
 * @property string $action Função do controller da tabela.
 * @property bool $multiplo Aceita mais de um registro selecionado.
 * @property bool $obrigatorio_selecao Só habilita com registro selecionado.
 * @property int $ordem
 */
#[Fillable(['gerenciamento_id', 'grupo_botao_id', 'nome', 'titulo', 'icone', 'cor', 'action', 'multiplo', 'obrigatorio_selecao', 'ordem'])]
#[Table('est_gerenciamento_botao')]
#[UseFactory(BotaoFactory::class)]
class est_model_gerenciamento_botao extends ModelBase
{
    /** @use HasFactory<BotaoFactory> */
    use CentralConnection, HasFactory;

    protected array $camposDeTraducao = ['titulo'];

    /**
     * @return BelongsTo<est_model_gerenciamento, $this>
     */
    public function gerenciamento(): BelongsTo
    {
        return $this->belongsTo(est_model_gerenciamento::class, 'gerenciamento_id');
    }

    /**
     * @return BelongsTo<est_model_gerenciamento_grupo_botao, $this>
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(est_model_gerenciamento_grupo_botao::class, 'grupo_botao_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'multiplo' => 'boolean',
            'obrigatorio_selecao' => 'boolean',
            'ordem' => 'integer',
        ];
    }
}
