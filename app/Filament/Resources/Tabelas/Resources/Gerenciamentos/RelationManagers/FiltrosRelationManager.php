<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers;

use App\Models\est_model_gerenciamento_filtro;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Campos oferecidos nos filtros da tela. O tipo de filtro segue o tipo do campo.
 */
class FiltrosRelationManager extends RelationManager
{
    protected static string $relationship = 'filtros';

    protected static ?string $title = 'Filtros';

    protected static ?string $modelLabel = 'filtro';

    protected static ?string $pluralModelLabel = 'filtros';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (est_model_gerenciamento_filtro $record): string => $record->campo->titulo)
            ->columns([
                TextColumn::make('campo.titulo')->label('Campo'),
                TextColumn::make('campo.nome_fisico')->label('Nome físico')->badge(),
            ])
            ->reorderable('ordem')
            ->paginated(false)
            ->emptyStateHeading('Nenhum filtro')
            ->headerActions([
                Action::make('adicionar')
                    ->label('Adicionar filtros')
                    ->schema([
                        Select::make('campos')
                            ->label('Campos da tabela')
                            ->multiple()
                            ->required()
                            ->options(fn (): array => $this->getOwnerRecord()->tabela->campos()
                                ->whereNotIn('id', $this->getOwnerRecord()->filtros()->pluck('campo_id'))
                                ->orderBy('id')
                                ->pluck('titulo', 'id')
                                ->all()),
                    ])
                    ->action(function (array $data): void {
                        $ordem = (int) $this->getOwnerRecord()->filtros()->max('ordem');

                        foreach ($data['campos'] as $campoId) {
                            $this->getOwnerRecord()->filtros()->create(['campo_id' => $campoId, 'ordem' => ++$ordem]);
                        }
                    }),
            ])
            ->recordActions([
                DeleteAction::make()->label('Remover'),
            ]);
    }
}
