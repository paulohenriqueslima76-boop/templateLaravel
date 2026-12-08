<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Modulos\Base\ModelBase;
use Database\Factories\BotaoFormularioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Botão do topo de um formulário.
 *
 * @property int $id
 * @property int $formulario_id
 * @property int|null $grupo_botao_id
 * @property string $nome
 * @property string $titulo
 * @property string $icone
 * @property string $cor
 * @property string $action Função do controller da tabela.
 * @property bool $exige_registro Só habilita com o registro já salvo.
 * @property int $ordem
 */
#[Fillable(['formulario_id', 'grupo_botao_id', 'nome', 'titulo', 'icone', 'cor', 'action', 'exige_registro', 'ordem'])]
#[Table('est_formulario_botao')]
#[UseFactory(BotaoFormularioFactory::class)]
class est_model_formulario_botao extends ModelBase
{
    /** @use HasFactory<BotaoFormularioFactory> */
    use CentralConnection, HasFactory;

    protected array $camposDeTraducao = ['titulo'];

    /**
     * @return BelongsTo<est_model_formulario, $this>
     */
    public function formulario(): BelongsTo
    {
        return $this->belongsTo(est_model_formulario::class, 'formulario_id');
    }

    /**
     * @return BelongsTo<est_model_formulario_grupo_botao, $this>
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(est_model_formulario_grupo_botao::class, 'grupo_botao_id');
    }

    public function tela(): est_model_formulario
    {
        return $this->formulario;
    }

    public function tabelaAlvo(): est_model_tabela
    {
        return $this->formulario->gerenciamento->tabela;
    }

    /**
     * Por que o botão não pode ser usado com essa quantidade de registros.
     */
    public function motivoDeRecusa(int $quantidade): ?string
    {
        return $this->exige_registro && $quantidade === 0 ? 'Salve o registro antes de usar este botão.' : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exige_registro' => 'boolean',
            'ordem' => 'integer',
        ];
    }
}
