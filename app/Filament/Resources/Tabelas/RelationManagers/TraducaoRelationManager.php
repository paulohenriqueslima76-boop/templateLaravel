<?php

namespace App\Filament\Resources\Tabelas\RelationManagers;

use App\Modulos\est\Models\est_model_campo;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Campos que representam um registro da tabela, na ordem em que são exibidos.
 */
class TraducaoRelationManager extends RelationManager
{
    protected static string $relationship = 'camposDeTraducao';

    protected static ?string $title = 'Tradução';

    protected static ?string $modelLabel = 'campo';

    protected static ?string $pluralModelLabel = 'campos';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('titulo')
            ->columns([
                TextColumn::make('titulo')
                    ->label('Título'),

                TextColumn::make('nome_fisico')
                    ->label('Nome físico')
                    ->badge(),
            ])
            ->reorderable('ordem_traducao')
            ->paginated(false)
            ->emptyStateHeading('Nenhum campo na tradução')
            ->emptyStateDescription('Cadastre os campos na aba Campos e adicione aqui os que identificam um registro.')
            ->headerActions([
                Action::make('adicionar')
                    ->label('Adicionar campo')
                    ->schema([
                        Select::make('campos')
                            ->label('Campos')
                            ->multiple()
                            ->required()
                            ->options(fn (): array => $this->getOwnerRecord()->campos()
                                ->whereNull('ordem_traducao')
                                ->pluck('titulo', 'id')
                                ->all()),
                    ])
                    ->action(function (array $data): void {
                        $ordem = (int) $this->getOwnerRecord()->campos()->max('ordem_traducao');

                        foreach ($data['campos'] as $id) {
                            $this->getOwnerRecord()->campos()->whereKey($id)->update(['ordem_traducao' => ++$ordem]);
                        }
                    }),
            ])
            ->recordActions([
                Action::make('remover')
                    ->label('Remover')
                    ->color('danger')
                    ->action(fn (est_model_campo $record) => $record->update(['ordem_traducao' => null])),
            ]);
    }
}
