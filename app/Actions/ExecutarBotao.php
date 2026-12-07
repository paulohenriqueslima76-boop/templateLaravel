<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\ExecucaoDeBotaoException;
use App\Http\Controllers\ControllerBase;
use App\Models\est_model_gerenciamento_botao;
use App\Models\est_model_tabela;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Chama a função do controller da tabela configurada no botão.
 *
 * O nome da função vem do banco, então só são aceitas funções públicas cujo
 * primeiro parâmetro é a coleção dos registros selecionados:
 *
 *     public function aprovar(Collection $registros): ?string
 *
 * O texto retornado, se houver, é mostrado ao usuário.
 */
class ExecutarBotao
{
    public const REGRA_ACTION = '/^[A-Za-z][A-Za-z0-9_]*$/';

    /**
     * @param  EloquentCollection<int, covariant \App\Models\ModelBase>  $registros
     */
    public function handle(est_model_gerenciamento_botao $botao, EloquentCollection $registros): ?string
    {
        if ($botao->obrigatorio_selecao && $registros->isEmpty()) {
            throw new ExecucaoDeBotaoException('Selecione um registro.');
        }

        if (! $botao->multiplo && $registros->count() > 1) {
            throw new ExecucaoDeBotaoException('Este botão aceita só um registro por vez.');
        }

        $tabela = $botao->gerenciamento->tabela;

        if (! in_array($botao->action, $this->funcoesDisponiveis($tabela), true)) {
            throw new ExecucaoDeBotaoException(
                "Crie em {$tabela->controller} a função: public function {$botao->action}(Collection \$registros)"
            );
        }

        $retorno = app($tabela->classeDoController())->{$botao->action}($registros);

        return is_string($retorno) ? $retorno : null;
    }

    /**
     * Funções do controller da tabela que um botão pode chamar.
     *
     * @return list<string>
     */
    public function funcoesDisponiveis(est_model_tabela $tabela): array
    {
        $classe = $tabela->classeDoController();

        if (! is_subclass_of($classe, ControllerBase::class)) {
            return [];
        }

        return collect((new ReflectionClass($classe))->getMethods(ReflectionMethod::IS_PUBLIC))
            ->filter(fn (ReflectionMethod $funcao): bool => $this->recebeOsRegistros($funcao))
            ->map(fn (ReflectionMethod $funcao): string => $funcao->getName())
            ->values()
            ->all();
    }

    private function recebeOsRegistros(ReflectionMethod $funcao): bool
    {
        $tipo = ($funcao->getParameters()[0] ?? null)?->getType();

        return ! $funcao->isStatic()
            && preg_match(self::REGRA_ACTION, $funcao->getName()) === 1
            && $funcao->getNumberOfRequiredParameters() <= 1
            && $tipo instanceof ReflectionNamedType
            && in_array($tipo->getName(), [Collection::class, EloquentCollection::class], true);
    }
}
