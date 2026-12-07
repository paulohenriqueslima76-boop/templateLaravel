<?php

namespace App\Filament\Resources\Formularios\RelationManagers;

use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Abas além da Geral, que todo formulário já tem.
 */
class TabsRelationManager extends RelationManager
{
    protected static string $relationship = 'tabs';

    protected static ?string $title = 'Tab pages';

    protected static ?string $modelLabel = 'tab page';

    protected static ?string $pluralModelLabel = 'tab pages';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nome')
                ->label('Nome')
                ->required()
                ->maxLength(60)
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (mb_strtolower(trim((string) $value)) === 'geral') {
                        $fail('A aba Geral já existe em todo formulário.');
                    }
                })
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('formulario_id', $this->getOwnerRecord()->getKey())),

            TextInput::make('ordem')
                ->label('Ordem')
                ->required()
                ->integer()
                ->minValue(0)
                ->default(fn (): int => (int) $this->getOwnerRecord()->tabs()->max('ordem') + 1),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->columns([
                TextColumn::make('nome')->label('Nome'),
            ])
            ->reorderable('ordem')
            ->paginated(false)
            ->emptyStateHeading('Só a aba Geral')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->modalDescription('Os componentes e grupos desta tab page voltam para a aba Geral.'),
            ]);
    }
}
