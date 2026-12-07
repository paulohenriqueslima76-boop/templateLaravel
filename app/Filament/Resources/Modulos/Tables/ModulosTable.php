<?php

namespace App\Filament\Resources\Modulos\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ModulosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('icone')
                    ->label('Ícone')
                    ->icon(fn (string $state): string => $state),

                TextColumn::make('nome')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('sigla')
                    ->label('Sigla')
                    ->badge()
                    ->searchable(),

                TextColumn::make('descricao')
                    ->label('Descrição')
                    ->limit(60),

                ColorColumn::make('cor')
                    ->label('Cor'),

                TextColumn::make('destino')
                    ->label('Exibido em')
                    ->badge(),
            ])
            ->defaultSort('id')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
