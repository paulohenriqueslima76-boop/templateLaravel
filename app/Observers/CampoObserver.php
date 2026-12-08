<?php

declare(strict_types=1);

namespace App\Observers;

use App\Modulos\est\Models\est_model_campo;

class CampoObserver
{
    /**
     * Não exclui um campo usado como ligação por uma chave estrangeira
     * (retornar false cancela a exclusão).
     */
    public function deleting(est_model_campo $campo): ?bool
    {
        return est_model_campo::query()->where('campo_ligacao_id', $campo->id)->exists() ? false : null;
    }
}
