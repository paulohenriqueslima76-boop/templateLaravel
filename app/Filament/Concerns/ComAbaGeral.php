<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

/**
 * Páginas de criar e editar sem outras abas: o formulário fica num card com a
 * aba Geral.
 */
trait ComAbaGeral
{
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()->tabs([
                Tab::make('Geral')->schema([$this->getFormContentComponent()]),
            ]),
        ]);
    }
}
