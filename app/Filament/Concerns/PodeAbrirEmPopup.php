<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;

/**
 * Página que, com `?popup=1`, é mostrada sem menu e sem título para caber num
 * pop-up (o título fica no próprio pop-up).
 */
trait PodeAbrirEmPopup
{
    #[Locked]
    public bool $emPopup = false;

    public function mountPodeAbrirEmPopup(): void
    {
        $this->emPopup = request()->boolean('popup');
    }

    public function getLayout(): string
    {
        return $this->emPopup ? 'filament-panels::components.layout.base' : parent::getLayout();
    }

    public function getHeading(): string|Htmlable|null
    {
        return $this->emPopup ? null : parent::getHeading();
    }

    /**
     * Ao fechar um pop-up (X, Esc ou Fechar) a tela é redesenhada por inteiro,
     * porque o que foi feito nele pode ter mudado os dados.
     */
    public function unmountAction(bool|string|null $cancelParentActions = null): void
    {
        parent::unmountAction($cancelParentActions);

        $this->forceRender();
    }
}
