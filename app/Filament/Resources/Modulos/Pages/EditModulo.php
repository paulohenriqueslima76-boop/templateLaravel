<?php

namespace App\Filament\Resources\Modulos\Pages;

use App\Filament\Concerns\ComAbaGeral;
use App\Filament\Resources\Modulos\ModuloResource;
use App\Modulos\est\Models\est_model_modulo;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditModulo extends EditRecord
{
    use ComAbaGeral;

    protected static string $resource = ModuloResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn (est_model_modulo $record): bool => $record->padrao)
                ->modalDescription('O módulo sai do menu do painel central e das empresas.'),
        ];
    }

    protected function afterSave(): void
    {
        $this->dispatch('refresh-sidebar');
    }
}
