<?php

declare(strict_types=1);

namespace App\Modulos\Base;

use App\Http\Controllers\Controller;
use App\Modulos\Base\ModelBase;
use Illuminate\Database\Eloquent\Builder;

/**
 * Base dos controllers das telas de gerenciamento (padrão {sigla}_gerenciamento_{nome}).
 *
 * Uma função pública que recebe os registros selecionados pode ser usada como
 * action de um botão da tela (veja App\Actions\ExecutarBotao):
 *
 *     public function aprovar(Collection $registros): ?string
 */
abstract class BaseGerenciamento extends Controller
{
    /**
     * Consulta da grid. Sobrescreva para restringir ou ordenar os registros.
     *
     * @param  Builder<ModelBase>  $consulta
     * @return Builder<ModelBase>
     */
    public function consulta(Builder $consulta): Builder
    {
        return $consulta;
    }
}
