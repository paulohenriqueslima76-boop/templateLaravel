<?php

declare(strict_types=1);

namespace App\Observers;

use App\Modulos\Base\PastaDoModulo;
use App\Modulos\est\Models\est_model_modulo;

class ModuloObserver
{
    /**
     * Todo módulo tem a própria pasta de código. Em produção nada é escrito, e a
     * pasta não é apagada junto com o módulo, porque pode ter código.
     */
    public function saved(est_model_modulo $modulo): void
    {
        if (! app()->isProduction()) {
            PastaDoModulo::criar(mb_strtolower($modulo->sigla));
        }
    }

    /**
     * Módulos padrão não podem ser excluídos (retornar false cancela a exclusão).
     */
    public function deleting(est_model_modulo $modulo): ?bool
    {
        return $modulo->padrao ? false : null;
    }
}
