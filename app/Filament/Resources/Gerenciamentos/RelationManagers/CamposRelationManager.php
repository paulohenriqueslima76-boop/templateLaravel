<?php

namespace App\Filament\Resources\Gerenciamentos\RelationManagers;

use App\Enums\TipoCampo;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_gerenciamento_campo;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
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

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Geral')
                        ->schema([
                            TextInput::make('ordem')
                                ->label('Ordem')
                                ->required()
                                ->integer()
                                ->minValue(0),
                        ]),

                    Tab::make('Parâmetros')
                        ->schema([
                            Toggle::make('pesquisavel')
                                ->label('Pesquisável')
                                ->helperText('A caixa de pesquisa da tela procura neste campo.'),

                            Toggle::make('ordenavel')
                                ->label('Ordenável')
                                ->helperText('Clicar no título da coluna ordena a tela.'),
                        ]),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitle(fn (est_model_gerenciamento_campo $record): string => $record->campo->titulo)
            ->columns([
                TextInputColumn::make('ordem')
                    ->label('Ordem')
                    ->type('number')
                    ->rules(['required', 'integer', 'min:0']),

                TextColumn::make('campo.titulo')->label('Campo'),

                TextColumn::make('campo.nome_fisico')->label('Nome físico')->badge(),

                IconColumn::make('pesquisavel')->label('Pesquisável')->boolean(),

                IconColumn::make('ordenavel')->label('Ordenável')->boolean(),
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
                            $this->getOwnerRecord()->campos()->create([
                                'campo_id' => $campoId,
                                'ordem' => ++$ordem,
                                'ordenavel' => true,
                                'pesquisavel' => in_array(est_model_campo::find($campoId)->tipo, [TipoCampo::String, TipoCampo::Char, TipoCampo::Text], true),
                            ]);
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->label('Remover'),
            ]);
    }
}
