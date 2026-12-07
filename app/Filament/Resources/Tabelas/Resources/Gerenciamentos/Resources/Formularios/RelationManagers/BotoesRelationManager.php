<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\RelationManagers;

use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\BotoesRelationManager as BotoesDoGerenciamento;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;

/**
 * Botões do topo do formulário: como os do gerenciamento, mas sempre com action
 * e agindo sobre o registro aberto.
 */
class BotoesRelationManager extends BotoesDoGerenciamento
{
    protected function oQueOBotaoFaz(): array
    {
        return [$this->campoDaAction()];
    }

    protected function parametros(): array
    {
        return [
            Toggle::make('exige_registro')
                ->label('Exige registro salvo')
                ->default(true)
                ->helperText('O botão fica desabilitado enquanto o registro é novo.'),
        ];
    }

    protected function normalizar(array $dados): array
    {
        return $dados;
    }

    protected function colunas(): array
    {
        return [
            TextColumn::make('titulo')->label('Título'),
            TextColumn::make('action')->label('Action')->badge(),
            TextColumn::make('grupo.nome')->label('Grupo')->placeholder('—'),
            IconColumn::make('exige_registro')->label('Exige registro salvo')->boolean(),
        ];
    }
}
