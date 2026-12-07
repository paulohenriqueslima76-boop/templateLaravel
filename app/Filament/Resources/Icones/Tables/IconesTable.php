<?php

namespace App\Filament\Resources\Icones\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class IconesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('icone')->label('Ícone')->icon(fn (string $state): string => $state),
                TextColumn::make('nome')->label('Nome')->searchable()->sortable(),
                ColorColumn::make('cor')->label('Cor'),
                TextColumn::make('modulo.nome')->label('Módulo')->sortable(),
                TextColumn::make('gerenciamento.titulo')->label('Gerenciamento')->sortable(),
            ])
            ->filters([
                SelectFilter::make('modulo')->label('Módulo')->relationship('modulo', 'nome'),
            ])
            ->defaultSort('id')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
