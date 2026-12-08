<?php

declare(strict_types=1);

namespace App\Observers;

use App\Actions\SincronizarPermissoes;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_gerenciamento;

/**
 * Atualiza o Shield quando um formulário é criado, muda de lugar ou é excluído.
 * Excluir um gerenciamento apaga os formulários dele em cascata, no banco.
 */
class TelaObserver
{
    public function __construct(private SincronizarPermissoes $permissoes) {}

    public function saved(est_model_formulario|est_model_gerenciamento $tela): void
    {
        $mudou = $tela instanceof est_model_formulario
            ? $tela->wasRecentlyCreated || $tela->wasChanged(['gerenciamento_id', 'nome'])
            : $tela->wasChanged('tabela_id');

        $tabela = $tela instanceof est_model_formulario ? $tela->gerenciamento->tabela : $tela->tabela;

        // As telas do sistema não têm permissão própria.
        if ($mudou && ! $tabela->padrao) {
            $this->permissoes->handle();
        }
    }

    public function deleted(est_model_formulario|est_model_gerenciamento $tela): void
    {
        $this->permissoes->handle();
    }
}
