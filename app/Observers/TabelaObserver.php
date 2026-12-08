<?php

declare(strict_types=1);

namespace App\Observers;

use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_tabela;

class TabelaObserver
{
    /**
     * Não exclui tabelas do próprio sistema nem tabelas referenciadas por outras
     * (retornar false cancela a exclusão).
     */
    public function deleting(est_model_tabela $tabela): ?bool
    {
        $referenciada = est_model_campo::query()
            ->where('tabela_ligacao_id', $tabela->id)
            ->whereNot('tabela_id', $tabela->id)
            ->exists();

        if ($tabela->padrao || $referenciada) {
            return false;
        }

        // Antes da tabela, para que um campo que referencia a própria tabela não a trave.
        $tabela->campos()->delete();

        return null;
    }
}
