<?php

namespace App\Filament\Actions;

use App\Actions\GerarControllerDaTela;
use App\Exceptions\GeracaoDeArquivosException;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_gerenciamento;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Botão "Gerar controller" das páginas de gerenciamento e formulário.
 */
class GerarControllerAction
{
    public static function make(): Action
    {
        return Action::make('gerarController')
            ->label('Gerar controller')
            ->icon(Heroicon::OutlinedCodeBracket)
            ->color('gray')
            ->visible(fn (): bool => ! app()->isProduction())
            ->action(function (est_model_gerenciamento|est_model_formulario $record): void {
                try {
                    $criado = app(GerarControllerDaTela::class)->handle($record);
                } catch (GeracaoDeArquivosException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title($criado ? 'Controller gerado.' : 'O controller já existe e foi mantido.')
                    ->body("app/Modulos/{$record->siglaDaPasta()}/{$record->tipoDePasta()}/{$record->controller}.php")
                    ->send();
            });
    }
}
