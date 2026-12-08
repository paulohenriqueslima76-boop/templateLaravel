<?php

namespace App\Filament\Resources\Tabelas\Actions;

use App\Actions\GerarArquivosDaTabela;
use App\Enums\Destino;
use App\Exceptions\GeracaoDeArquivosException;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class GerarArquivosAction
{
    public static function make(): Action
    {
        return Action::make('gerarArquivos')
            ->label('Gerar arquivos')
            ->icon(Heroicon::OutlinedDocumentPlus)
            ->visible(fn (est_model_tabela $record): bool => ! $record->padrao
                && ! app()->isProduction()
                && auth()->user()->can('update', $record))
            ->modalDescription('Cria o model, o controller e a migration desta tabela, com os campos já cadastrados. A migration não é executada automaticamente.')
            ->schema([
                Toggle::make('sobrescrever')
                    ->label('Sobrescrever arquivos que já existem')
                    ->helperText('Alterações feitas à mão neles serão perdidas.'),
            ])
            ->action(function (array $data, est_model_tabela $record, GerarArquivosDaTabela $gerar): void {
                try {
                    $resultado = $gerar->handle($record, $data['sobrescrever']);
                } catch (GeracaoDeArquivosException $exception) {
                    Notification::make()->danger()->title('Arquivos não gerados')->body(e($exception->getMessage()))->persistent()->send();

                    return;
                }

                $linhas = [
                    ...array_map(fn (string $arquivo): string => "Gerado: {$arquivo}", $resultado['criados']),
                    ...array_map(fn (string $arquivo): string => "Mantido (já existia): {$arquivo}", $resultado['mantidos']),
                    'Para criar a tabela no banco: '.match ($record->destino) {
                        Destino::Pai => 'php artisan migrate',
                        Destino::Clientes => 'php artisan tenants:migrate',
                        Destino::Ambos => 'php artisan migrate e php artisan tenants:migrate',
                    },
                ];

                Notification::make()
                    ->success()
                    ->title('Geração concluída')
                    ->body(implode('<br>', array_map(e(...), $linhas)))
                    ->persistent()
                    ->send();
            });
    }
}
