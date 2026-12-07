<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Cartões com título que agrupam componentes.
 */
class GruposDeCampoRelationManager extends RelationManager
{
    protected static string $relationship = 'gruposDeCampo';

    protected static ?string $title = 'Grupos de componentes';

    protected static ?string $modelLabel = 'grupo';

    protected static ?string $pluralModelLabel = 'grupos';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nome')
                ->label('Nome')
                ->required()
                ->maxLength(60)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('formulario_id', $this->getOwnerRecord()->getKey())),

            Select::make('tab_id')
                ->label('Tab page')
                ->placeholder('Fora das tabs')
                ->options(fn (): array => $this->getOwnerRecord()->tabs()->pluck('nome', 'id')->all()),

            TextInput::make('ordem')
                ->label('Ordem')
                ->required()
                ->integer()
                ->minValue(0)
                ->default(fn (): int => (int) $this->getOwnerRecord()->gruposDeCampo()->max('ordem') + 1),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->columns([
                TextColumn::make('nome')->label('Nome'),
                TextColumn::make('tab.nome')->label('Tab page')->placeholder('—'),
            ])
            ->reorderable('ordem')
            ->paginated(false)
            ->emptyStateHeading('Nenhum grupo de componentes')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Os componentes do grupo continuam no formulário, soltos.'),
            ]);
    }
}
