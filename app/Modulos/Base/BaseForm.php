<?php

declare(strict_types=1);

namespace App\Modulos\Base;

use App\Http\Controllers\Controller;
use App\Modulos\Base\ModelBase;

/**
 * Base dos controllers dos formulários (padrão {sigla}_form_{nome}).
 *
 * Uma função pública que recebe os registros pode ser usada como action de um
 * botão do formulário (veja App\Actions\ExecutarBotao):
 *
 *     public function aprovar(Collection $registros): ?string
 */
abstract class BaseForm extends Controller
{
    /**
     * Chamada com os dados já validados. O retorno é o que será gravado.
     *
     * @param  array<string, mixed>  $dados
     * @param  ModelBase|null  $registro  Nulo em um cadastro novo.
     * @return array<string, mixed>
     */
    public function antesDeSalvar(array $dados, ?ModelBase $registro): array
    {
        return $dados;
    }

    public function depoisDeSalvar(ModelBase $registro): void {}
}
