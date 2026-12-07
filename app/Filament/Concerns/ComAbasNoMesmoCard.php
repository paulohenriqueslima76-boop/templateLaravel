<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;

/**
 * Páginas de edição com relation managers: a aba Geral (o formulário) e as
 * demais ficam dentro do mesmo card.
 */
trait ComAbasNoMesmoCard
{
    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Geral';
    }

    public function getRelationManagersContentComponent(): Component
    {
        $abas = parent::getRelationManagersContentComponent();

        return $abas instanceof Tabs ? $abas->contained() : $abas;
    }
}
