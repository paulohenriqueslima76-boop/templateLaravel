<?php

namespace App\Filament\Resources\Tabelas\RelationManagers;

use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\GerenciamentoResource;
use App\Models\est_model_gerenciamento;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Telas de data grid da tabela. Cada uma é configurada na própria página.
 */
class GerenciamentosRelationManager extends RelationManager
{
    protected static string $relationship = 'gerenciamentos';

    protected static ?string $title = 'Gerenciamento';

    protected static ?string $relatedResource = GerenciamentoResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('titulo')->label('Título')->searchable(),
                TextColumn::make('nome')->label('Nome')->searchable(),
                TextColumn::make('campos_count')->label('Campos')->counts('campos'),
                TextColumn::make('botoes_count')->label('Botões')->counts('botoes'),
            ])
            ->emptyStateHeading('Nenhuma tela de gerenciamento')
            ->headerActions([
                CreateAction::make()
                    ->successRedirectUrl(fn (est_model_gerenciamento $record): string => GerenciamentoResource::getUrl('edit', [
                        'tabela' => $record->tabela_id,
                        'record' => $record,
                    ])),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
