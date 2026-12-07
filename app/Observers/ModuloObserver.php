<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\est_model_modulo;

class ModuloObserver
{
    /**
     * Módulos padrão não podem ser excluídos (retornar false cancela a exclusão).
     */
    public function deleting(est_model_modulo $modulo): ?bool
    {
        return $modulo->padrao ? false : null;
    }
}
