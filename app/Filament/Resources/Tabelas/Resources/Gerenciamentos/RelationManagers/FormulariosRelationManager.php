<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers;

use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\FormularioResource;
use App\Models\est_model_formulario;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Formulários da tela. Cada um é configurado na própria página.
 */
class FormulariosRelationManager extends RelationManager
{
    protected static string $relationship = 'formularios';

    protected static ?string $title = 'Formulários';

    protected static ?string $relatedResource = FormularioResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nome')->label('Nome')->searchable(),
                TextColumn::make('nome_fisico')->label('Nome físico')->badge(),
                TextColumn::make('quantidade_colunas')->label('Colunas'),
                TextColumn::make('componentes_count')->label('Componentes')->counts('componentes'),
            ])
            ->emptyStateHeading('Nenhum formulário')
            ->headerActions([
                CreateAction::make()
                    ->successRedirectUrl(fn (est_model_formulario $record): string => FormularioResource::getUrl('edit', [
                        'tabela' => $record->gerenciamento->tabela_id,
                        'gerenciamento' => $record->gerenciamento_id,
                        'record' => $record,
                    ])),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Os botões do gerenciamento que abrem este formulário também são excluídos.'),
            ]);
    }
}
