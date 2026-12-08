<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\ModelBase;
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
 * @property string|null $action Função do controller da tabela.
 * @property int|null $formulario_id Formulário que o botão abre, no lugar da action.
 * @property bool $multiplo Aceita mais de um registro selecionado.
 * @property bool $obrigatorio_selecao Só habilita com registro selecionado.
 * @property int $ordem
 */
#[Fillable(['gerenciamento_id', 'grupo_botao_id', 'nome', 'titulo', 'icone', 'cor', 'action', 'formulario_id', 'multiplo', 'obrigatorio_selecao', 'ordem'])]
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
     * @return BelongsTo<est_model_formulario, $this>
     */
    public function formulario(): BelongsTo
    {
        return $this->belongsTo(est_model_formulario::class, 'formulario_id');
    }

    public function tela(): est_model_gerenciamento
    {
        return $this->gerenciamento;
    }

    public function tabelaAlvo(): est_model_tabela
    {
        return $this->gerenciamento->tabela;
    }

    /**
     * Por que o botão não pode ser usado com essa quantidade de registros.
     */
    public function motivoDeRecusa(int $quantidade): ?string
    {
        if ($this->obrigatorio_selecao && $quantidade === 0) {
            return 'Selecione um registro.';
        }

        return ! $this->multiplo && $quantidade > 1 ? 'Este botão aceita só um registro por vez.' : null;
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
