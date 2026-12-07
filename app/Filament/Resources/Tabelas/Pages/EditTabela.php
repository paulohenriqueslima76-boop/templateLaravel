<?php

namespace App\Filament\Resources\Tabelas\Pages;

use App\Filament\Resources\Tabelas\Actions\GerarArquivosAction;
use App\Filament\Resources\Tabelas\TabelaResource;
use App\Models\est_model_tabela;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTabela extends EditRecord
{
    protected static string $resource = TabelaResource::class;

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Dados';
    }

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
