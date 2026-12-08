<?php

namespace App\Filament\Resources\Gerenciamentos\Tables;

use App\Modulos\est\Models\est_model_gerenciamento;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GerenciamentosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('titulo')->label('Título')->searchable()->sortable(),
                TextColumn::make('nome')->label('Nome')->searchable()->sortable(),
                TextColumn::make('tabela.nome')
                    ->label('Tabela')
                    ->formatStateUsing(fn (est_model_gerenciamento $record): string => $record->tabela->nomeFisico()),
                TextColumn::make('controller')->label('Controller'),
                TextColumn::make('campos_count')->label('Campos')->counts('campos'),
                TextColumn::make('botoes_count')->label('Botões')->counts('botoes'),
            ])
            ->filters([
                SelectFilter::make('tabela')->label('Tabela')->relationship('tabela', 'nome')->searchable()->preload(),
            ])
            ->defaultSort('id')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
