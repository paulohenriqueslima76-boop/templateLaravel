<?php

namespace App\Filament\Resources\Tabelas\Tables;

use App\Filament\Resources\Tabelas\Actions\GerarArquivosAction;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TabelasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sigla')
                    ->label('Sigla')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('nome')
                    ->label('Nome')
                    ->description(fn (est_model_tabela $record): string => $record->nomeFisico())
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge(),

                TextColumn::make('destino')
                    ->label('Criada em'),

                TextColumn::make('model')
                    ->label('Model'),

                TextColumn::make('controller')
                    ->label('Controller'),

                TextColumn::make('campos_count')
                    ->label('Campos')
                    ->counts('campos'),
            ])
            ->defaultSort('id')
            ->recordActions([
                GerarArquivosAction::make(),
                EditAction::make(),
            ]);
    }
}
