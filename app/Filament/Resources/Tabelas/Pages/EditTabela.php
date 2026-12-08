<?php

namespace App\Filament\Resources\Tabelas\Pages;

use App\Filament\Concerns\ComAbasNoMesmoCard;
use App\Filament\Resources\Tabelas\Actions\GerarArquivosAction;
use App\Filament\Resources\Tabelas\TabelaResource;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTabela extends EditRecord
{
    use ComAbasNoMesmoCard;

    protected static string $resource = TabelaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            GerarArquivosAction::make(),
            DeleteAction::make()
                ->hidden(fn (est_model_tabela $record): bool => $record->padrao)
                ->modalDescription('Remove o cadastro da tabela e dos campos. Os arquivos já gerados e a tabela no banco não são apagados.')
                ->failureNotificationTitle('Não foi possível excluir: outra tabela tem chave estrangeira para esta.'),
        ];
    }
}
