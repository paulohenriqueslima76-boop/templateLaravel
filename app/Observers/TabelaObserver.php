<?php

declare(strict_types=1);

namespace App\Observers;

use App\Actions\SincronizarPermissoes;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_tabela;

class TabelaObserver
{
    public function __construct(private SincronizarPermissoes $permissoes) {}

    public function updated(est_model_tabela $tabela): void
    {
        if (! $tabela->wasChanged('model')) {
            return;
        }

        $de = SincronizarPermissoes::assunto($tabela, $tabela->getOriginal('model'));
        $para = SincronizarPermissoes::assunto($tabela);

        if ($de !== null && $para !== null) {
            $this->permissoes->renomearTabela($de, $para);
        }
    }

    public function saved(est_model_tabela $tabela): void
    {
        if (! $tabela->padrao) {
            $this->permissoes->handle();
        }
    }

    public function deleted(est_model_tabela $tabela): void
    {
        if (($assunto = SincronizarPermissoes::assunto($tabela)) !== null) {
            $this->permissoes->removerTabela($assunto);
        }

        // Os formulários da tabela saem em cascata, no banco.
        $this->permissoes->handle();
    }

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
