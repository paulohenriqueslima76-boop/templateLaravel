<?php

namespace App\Filament\Resources\Gerenciamentos\RelationManagers;

use App\Filament\Resources\Formularios\FormularioResource;
use App\Filament\Resources\Formularios\Schemas\FormularioForm;
use App\Modulos\est\Models\est_model_formulario;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Formulários da tela. Cada um é configurado na própria página.
 */
class FormulariosRelationManager extends RelationManager
{
    protected static string $relationship = 'formularios';

    protected static ?string $title = 'Formulários';

    public function form(Schema $schema): Schema
    {
        return FormularioForm::configure($schema);
    }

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
                    ->successRedirectUrl(fn (est_model_formulario $record): string => FormularioResource::getUrl('edit', ['record' => $record])),
            ])
            ->recordActions([
                EditAction::make()->url(fn (est_model_formulario $record): string => FormularioResource::getUrl('edit', ['record' => $record])),
                DeleteAction::make()->modalDescription('Os botões do gerenciamento que abrem este formulário também são excluídos.'),
            ]);
    }
}
