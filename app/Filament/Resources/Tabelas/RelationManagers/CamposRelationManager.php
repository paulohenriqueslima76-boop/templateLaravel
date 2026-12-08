<?php

namespace App\Filament\Resources\Tabelas\RelationManagers;

use App\Actions\GerarArquivosDaTabela;
use App\Enums\TipoCampo;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class CamposRelationManager extends RelationManager
{
    /** Valor do campo de ligação que representa o id (gravado como nulo). */
    private const LIGACAO_PELO_ID = 'id';

    protected static string $relationship = 'campos';

    protected static ?string $title = 'Campos';

    protected static ?string $modelLabel = 'campo';

    protected static ?string $pluralModelLabel = 'campos';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('titulo')
                    ->label('Título')
                    ->required()
                    ->maxLength(100),

                TextInput::make('nome')
                    ->label('Nome')
                    ->required()
                    ->maxLength(60)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        if (blank($get('nome_fisico'))) {
                            $set('nome_fisico', Str::upper(Str::slug((string) $state, '_')));
                        }
                    }),

                TextInput::make('nome_fisico')
                    ->label('Nome físico')
                    ->helperText('Nome da coluna no banco, em caixa alta.')
                    ->required()
                    ->maxLength(60)
                    ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                    ->mutateStateForValidationUsing(fn (?string $state): string => Str::upper((string) $state))
                    ->dehydrateStateUsing(fn (?string $state): string => Str::upper((string) $state))
                    ->regex(GerarArquivosDaTabela::REGRA_NOME_FISICO)
                    ->notIn(est_model_campo::NOMES_RESERVADOS)
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('tabela_id', $this->getOwnerRecord()->getKey()),
                    ),

                Select::make('tipo')
                    ->label('Tipo')
                    ->required()
                    ->searchable()
                    ->options(TipoCampo::class)
                    ->default(TipoCampo::String)
                    // Chave estrangeira tem o mesmo tipo da coluna referenciada.
                    ->disabled(fn (Get $get): bool => (bool) $get('chave_estrangeira'))
                    ->dehydrated(),

                Toggle::make('chave_estrangeira')
                    ->label('Chave estrangeira')
                    ->live()
                    ->columnSpanFull()
                    ->afterStateHydrated(fn (Toggle $component, ?est_model_campo $record) => $component->state($record?->tabela_ligacao_id !== null)),

                Select::make('tabela_ligacao_id')
                    ->label('Tabela')
                    ->visible(fn (Get $get): bool => (bool) $get('chave_estrangeira'))
                    ->required()
                    ->searchable()
                    ->live()
                    ->options(fn (): array => est_model_tabela::query()
                        ->orderBy('sigla')
                        ->orderBy('nome')
                        ->get()
                        ->mapWithKeys(fn (est_model_tabela $tabela): array => [$tabela->id => $tabela->nomeFisico()])
                        ->all())
                    ->afterStateUpdated(function (Set $set): void {
                        $set('campo_ligacao_id', self::LIGACAO_PELO_ID);
                        $set('tipo', TipoCampo::UnsignedBigInteger->value);
                    }),

                Select::make('campo_ligacao_id')
                    ->label('Campo de ligação')
                    ->helperText('Um campo diferente do ID passa a ser único (sem valores repetidos) na tabela ligada.')
                    ->visible(fn (Get $get): bool => (bool) $get('chave_estrangeira'))
                    ->required()
                    ->selectablePlaceholder(false)
                    ->default(self::LIGACAO_PELO_ID)
                    ->live()
                    ->options(fn (Get $get, ?est_model_campo $record): array => $this->opcoesDeLigacao($get('tabela_ligacao_id'), $record))
                    ->afterStateHydrated(function (Select $component, mixed $state): void {
                        if (blank($state)) {
                            $component->state(self::LIGACAO_PELO_ID);
                        }
                    })
                    ->afterStateUpdated(fn (Set $set, mixed $state) => $set('tipo', $this->tipoDaLigacao($state)->value)),

                Textarea::make('texto_ajuda')
                    ->label('Texto de ajuda')
                    ->maxLength(1000)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('titulo')
            ->columns([
                TextColumn::make('titulo')
                    ->label('Título')
                    ->searchable(),

                TextColumn::make('nome')
                    ->label('Nome')
                    ->searchable(),

                TextColumn::make('nome_fisico')
                    ->label('Nome físico')
                    ->badge()
                    ->searchable(),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->state(fn (est_model_campo $record): string => $record->tipoEfetivo()->value),

                TextColumn::make('referencia')
                    ->label('Chave estrangeira')
                    ->state(fn (est_model_campo $record): ?string => $record->tabelaLigacao === null
                        ? null
                        : $record->tabelaLigacao->nomeFisico().'.'.($record->campoLigacao?->nome_fisico ?? 'ID')),

                TextColumn::make('texto_ajuda')
                    ->label('Texto de ajuda')
                    ->limit(40),
            ])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['tabelaLigacao', 'campoLigacao']))
            ->defaultSort('id')
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(fn (array $data): array => $this->prepararLigacao($data)),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateDataUsing(fn (array $data): array => $this->prepararLigacao($data)),
                DeleteAction::make()
                    ->failureNotificationTitle('Não foi possível excluir: este campo é usado como ligação por uma chave estrangeira.'),
            ]);
    }

    /**
     * O ID vem primeiro; depois, os campos da tabela que podem ser referenciados.
     *
     * @return array<int|string, string>
     */
    private function opcoesDeLigacao(mixed $tabelaId, ?est_model_campo $campoAtual): array
    {
        $campos = est_model_campo::query()
            ->where('tabela_id', $tabelaId)
            ->when($campoAtual, fn (Builder $query) => $query->whereKeyNot($campoAtual->id))
            ->orderBy('id')
            ->get()
            ->filter(fn (est_model_campo $campo): bool => $campo->tipoEfetivo()->podeSerLigacao())
            ->mapWithKeys(fn (est_model_campo $campo): array => [$campo->id => "{$campo->nome_fisico} ({$campo->titulo})"]);

        return [self::LIGACAO_PELO_ID => 'ID (chave primária)'] + $campos->all();
    }

    private function tipoDaLigacao(mixed $campoLigacao): TipoCampo
    {
        if (blank($campoLigacao) || $campoLigacao === self::LIGACAO_PELO_ID) {
            return TipoCampo::UnsignedBigInteger;
        }

        return est_model_campo::findOrFail($campoLigacao)->tipoEfetivo();
    }

    /**
     * Converte o formulário para as colunas de est_campo.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepararLigacao(array $data): array
    {
        if ($data['chave_estrangeira']) {
            $data['tipo'] = $this->tipoDaLigacao($data['campo_ligacao_id']);

            if ($data['campo_ligacao_id'] === self::LIGACAO_PELO_ID) {
                $data['campo_ligacao_id'] = null;
            }
        } else {
            $data['tabela_ligacao_id'] = null;
            $data['campo_ligacao_id'] = null;
        }

        unset($data['chave_estrangeira']);

        return $data;
    }
}
