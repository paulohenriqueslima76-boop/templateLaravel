<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Grupos de botões de uma tela ou de um formulário: no topo, um botão com seta que lista os botões dele.
 */
class GruposRelationManager extends RelationManager
{
    protected static string $relationship = 'grupos';

    protected static ?string $title = 'Grupos de botões';

    protected static ?string $modelLabel = 'grupo';

    protected static ?string $pluralModelLabel = 'grupos';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nome')
                ->label('Nome')
                ->required()
                ->maxLength(60)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where($this->getOwnerRecord()->grupos()->getForeignKeyName(), $this->getOwnerRecord()->getKey())),

            ColorPicker::make('cor')
                ->label('Cor')
                ->required()
                ->default('#6366f1')
                ->regex('/^#[0-9a-fA-F]{6}$/'),

            TextInput::make('ordem')
                ->label('Ordem')
                ->required()
                ->integer()
                ->minValue(0)
                ->default(fn (): int => (int) $this->getOwnerRecord()->grupos()->max('ordem') + 1),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->columns([
                TextColumn::make('nome')->label('Nome'),
                ColorColumn::make('cor')->label('Cor'),
                TextColumn::make('botoes_count')->label('Botões')->counts('botoes'),
            ])
            ->reorderable('ordem')
            ->paginated(false)
            ->emptyStateHeading('Nenhum grupo de botões')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Os botões do grupo continuam na tela, como botões soltos.'),
            ]);
    }
}
