<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;

/**
 * Faz uma ação abrir outra tela do sistema num pop-up, por cima da atual.
 */
class PopupDeTela
{
    /**
     * @param  Closure  $url  Endereço da tela, já com `popup=1`; recebe as mesmas
     *                        injeções das closures da ação.
     */
    public static function configurar(Action $action, Closure $url): Action
    {
        return $action
            ->modalContent(fn (Action $action): View => view('filament.popup', ['url' => $action->evaluate($url)]))
            ->modalWidth(Width::SevenExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Fechar')
            // Um clique fora descartaria o que está sendo digitado dentro do pop-up.
            ->closeModalByClickingAway(false);
    }
}
