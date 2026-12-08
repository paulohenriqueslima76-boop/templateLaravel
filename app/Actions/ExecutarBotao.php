<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\ExecucaoDeBotaoException;
use App\Modulos\Base\ControllerBase;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_formulario_botao;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_gerenciamento_botao;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Chama a função configurada no botão, procurada no controller da tela e no da
 * tabela.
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
     * @param  EloquentCollection<int, covariant \App\Modulos\Base\ModelBase>  $registros
     */
    public function handle(est_model_gerenciamento_botao|est_model_formulario_botao $botao, EloquentCollection $registros): ?string
    {
        if (($motivo = $botao->motivoDeRecusa($registros->count())) !== null) {
            throw new ExecucaoDeBotaoException($motivo);
        }

        $tela = $botao->tela();
        $classe = $this->funcoesDisponiveis($tela)[$botao->action] ?? null;

        if ($classe === null) {
            throw new ExecucaoDeBotaoException(
                "Crie em {$tela->controller} a função: public function {$botao->action}(Collection \$registros)"
            );
        }

        $retorno = app($classe)->{$botao->action}($registros);

        return is_string($retorno) ? $retorno : null;
    }

    /**
     * Funções que um botão da tela pode chamar, com a classe de cada uma. Quando
     * o nome se repete, a do controller da tela vence a do controller da tabela.
     *
     * @return array<string, class-string>
     */
    public function funcoesDisponiveis(est_model_gerenciamento|est_model_formulario $tela): array
    {
        $tabela = $tela instanceof est_model_formulario ? $tela->gerenciamento->tabela : $tela->tabela;

        return [
            ...$this->funcoesDe($tabela->classeDoController(), ControllerBase::class),
            ...$this->funcoesDe($tela->classeDoController(), $tela->baseDoController()),
        ];
    }

    /**
     * @param  class-string  $base
     * @return array<string, class-string>
     */
    private function funcoesDe(string $classe, string $base): array
    {
        if (! is_subclass_of($classe, $base)) {
            return [];
        }

        return collect((new ReflectionClass($classe))->getMethods(ReflectionMethod::IS_PUBLIC))
            ->filter(fn (ReflectionMethod $funcao): bool => $this->recebeOsRegistros($funcao))
            ->mapWithKeys(fn (ReflectionMethod $funcao): array => [$funcao->getName() => $classe])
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
