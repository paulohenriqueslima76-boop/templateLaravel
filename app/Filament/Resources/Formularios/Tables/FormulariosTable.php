<?php

namespace App\Filament\Resources\Formularios\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FormulariosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->label('Nome')->searchable()->sortable(),
                TextColumn::make('nome_fisico')->label('Nome físico')->badge()->searchable(),
                TextColumn::make('gerenciamento.titulo')->label('Gerenciamento')->sortable(),
                TextColumn::make('controller')->label('Controller'),
                TextColumn::make('componentes_count')->label('Componentes')->counts('componentes'),
            ])
            ->filters([
                SelectFilter::make('gerenciamento')->label('Gerenciamento')->relationship('gerenciamento', 'titulo')->searchable()->preload(),
            ])
            ->defaultSort('id')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Os botões do gerenciamento que abrem este formulário também são excluídos.'),
            ]);
    }
}
