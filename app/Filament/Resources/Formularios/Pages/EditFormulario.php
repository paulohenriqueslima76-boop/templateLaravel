<?php

namespace App\Filament\Resources\Formularios\Pages;

use App\Filament\Actions\GerarControllerAction;
use App\Filament\Concerns\ComAbasNoMesmoCard;
use App\Filament\Pages\PaginaFormulario;
use App\Filament\Resources\Formularios\FormularioResource;
use App\Modulos\est\Models\est_model_formulario;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditFormulario extends EditRecord
{
    use ComAbasNoMesmoCard;

    protected static string $resource = FormularioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('abrirFormulario')
                ->label('Abrir formulário')
                ->icon(Heroicon::OutlinedDocumentText)
                ->visible(fn (): bool => PaginaFormulario::canAccess())
                ->disabled(fn (est_model_formulario $record): bool => $record->gerenciamento->motivoIndisponivel() !== null)
                ->tooltip(fn (est_model_formulario $record): ?string => $record->gerenciamento->motivoIndisponivel())
                ->url(fn (est_model_formulario $record): string => PaginaFormulario::getUrl(['formulario' => $record->id])),

            GerarControllerAction::make(),

            DeleteAction::make()->modalDescription('Os botões do gerenciamento que abrem este formulário também são excluídos.'),
        ];
    }
}
