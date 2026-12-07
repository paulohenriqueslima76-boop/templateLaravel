<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;

/**
 * Colunas da tela. A ordem pode ser digitada ou mudada arrastando as linhas.
 */
class CamposRelationManager extends RelationManager
{
    protected static string $relationship = 'campos';

    protected static ?string $title = 'Campos';

    protected static ?string $modelLabel = 'campo';

    protected static ?string $pluralModelLabel = 'campos';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextInputColumn::make('ordem')
                    ->label('Ordem')
                    ->type('number')
                    ->rules(['required', 'integer', 'min:0']),

                TextColumn::make('campo.titulo')->label('Campo'),

                TextColumn::make('campo.nome_fisico')->label('Nome físico')->badge(),
            ])
            ->reorderable('ordem')
            ->paginated(false)
            ->emptyStateHeading('Nenhum campo na tela')
            ->headerActions([
                Action::make('adicionar')
                    ->label('Adicionar campos')
                    ->schema([
                        Select::make('campos')
                            ->label('Campos da tabela')
                            ->multiple()
                            ->required()
                            ->options(fn (): array => $this->getOwnerRecord()->tabela->campos()
                                ->whereNotIn('id', $this->getOwnerRecord()->campos()->pluck('campo_id'))
                                ->orderBy('id')
                                ->pluck('titulo', 'id')
                                ->all())
                            ->helperText('As colunas entram na ordem em que você escolher.'),
                    ])
                    ->action(function (array $data): void {
                        $ordem = (int) $this->getOwnerRecord()->campos()->max('ordem');

                        foreach ($data['campos'] as $campoId) {
                            $this->getOwnerRecord()->campos()->create(['campo_id' => $campoId, 'ordem' => ++$ordem]);
                        }
                    }),
            ])
            ->recordActions([
                DeleteAction::make()->label('Remover'),
            ]);
    }
}
