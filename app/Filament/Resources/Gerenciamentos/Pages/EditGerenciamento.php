<?php

namespace App\Filament\Resources\Gerenciamentos\Pages;

use App\Filament\Actions\GerarControllerAction;
use App\Filament\Concerns\ComAbasNoMesmoCard;
use App\Filament\Pages\PaginaGerenciamento;
use App\Filament\Resources\Gerenciamentos\GerenciamentoResource;
use App\Modulos\est\Models\est_model_gerenciamento;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditGerenciamento extends EditRecord
{
    use ComAbasNoMesmoCard;

    protected static string $resource = GerenciamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('abrirTela')
                ->label('Abrir tela')
                ->icon(Heroicon::OutlinedTableCells)
                ->visible(fn (): bool => PaginaGerenciamento::canAccess())
                ->disabled(fn (est_model_gerenciamento $record): bool => $record->motivoIndisponivel() !== null)
                ->tooltip(fn (est_model_gerenciamento $record): ?string => $record->motivoIndisponivel())
                ->url(fn (est_model_gerenciamento $record): string => PaginaGerenciamento::getUrl(['gerenciamento' => $record->id])),

            GerarControllerAction::make(),

            DeleteAction::make(),
        ];
    }
}
