<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\RelationManagers;

use App\Enums\TipoComponente;
use App\Models\est_model_campo;
use App\Models\est_model_formulario_campo;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rule;

/**
 * Componentes do formulário, cada um ligado a um campo da tabela.
 */
class ComponentesRelationManager extends RelationManager
{
    protected static string $relationship = 'componentes';

    protected static ?string $title = 'Componentes';

    protected static ?string $modelLabel = 'componente';

    protected static ?string $pluralModelLabel = 'componentes';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Dados')
                        ->columns(2)
                        ->schema($this->dados()),

                    Tab::make('Parâmetros')
                        ->schema($this->parametros()),
                ]),
        ]);
    }

    /**
     * @return list<Component>
     */
    private function dados(): array
    {
        return [
            Select::make('campo_id')
                ->label('Campo da tabela')
                ->required()
                ->searchable()
                ->live()
                ->options(fn (?est_model_formulario_campo $record): array => $this->camposDisponiveis($record))
                ->afterStateUpdated(function (Set $set, mixed $state): void {
                    $campo = est_model_campo::find($state);

                    $set('nome', $campo?->titulo);
                    $set('tipo', $campo === null ? null : TipoComponente::compativeis($campo)[0] ?? null);
                    $set('mascara', null);
                }),

            Select::make('tipo')
                ->label('Tipo')
                ->required()
                ->live()
                ->options(fn (Get $get): array => collect(($campo = est_model_campo::find($get('campo_id'))) === null ? [] : TipoComponente::compativeis($campo))
                    ->mapWithKeys(fn (TipoComponente $tipo): array => [$tipo->value => $tipo->getLabel()])
                    ->all())
                ->afterStateUpdated(fn (Set $set) => $set('mascara', null)),

            TextInput::make('nome')
                ->label('Nome')
                ->required()
                ->maxLength(100)
                ->helperText('Rótulo exibido no formulário.'),

            TextInput::make('mascara')
                ->label('Máscara')
                ->maxLength(60)
                ->visible(fn (Get $get): bool => $this->mascaras($get) !== null)
                ->datalist(fn (Get $get): array => $this->mascaras($get) ?? [])
                ->helperText(fn (Get $get): string => $this->mascaras($get) === []
                    ? 'Formato livre, por exemplo ###-##-##. Use # para número, A para letra e * para qualquer um.'
                    : 'Opções: '.implode('  |  ', $this->mascaras($get) ?? []))
                ->rule(fn (Get $get) => ($this->mascaras($get) ?? []) === [] ? 'string' : Rule::in($this->mascaras($get))),

            Select::make('grupo_campo_id')
                ->label('Grupo de componentes')
                ->placeholder('Sem grupo')
                ->live()
                ->options(fn (): array => $this->getOwnerRecord()->gruposDeCampo()->pluck('nome', 'id')->all()),

            Select::make('tab_id')
                ->label('Tab page')
                ->placeholder('Fora das tabs')
                ->options(fn (): array => $this->getOwnerRecord()->tabs()->pluck('nome', 'id')->all())
                ->visible(fn (Get $get): bool => blank($get('grupo_campo_id'))),

            TextInput::make('ordem')
                ->label('Ordem')
                ->required()
                ->integer()
                ->minValue(0)
                ->default(fn (): int => (int) $this->getOwnerRecord()->componentes()->max('ordem') + 1),
        ];
    }

    /**
     * @return list<Component>
     */
    private function parametros(): array
    {
        return [
            Toggle::make('obrigatorio')
                ->label('Obrigatório')
                ->helperText('Não deixa salvar em branco. Não se aplica a componente somente leitura ou invisível.')
                ->disabled(fn (Get $get): bool => $get('somente_leitura') || $get('invisivel')),

            Toggle::make('somente_leitura')
                ->label('Somente leitura')
                ->live()
                ->helperText('Mostra o valor, mas não deixa alterar.'),

            Toggle::make('invisivel')
                ->label('Invisível')
                ->live()
                ->helperText('Não aparece no formulário.'),
        ];
    }

    /**
     * @return list<string>|null
     */
    private function mascaras(Get $get): ?array
    {
        $campo = est_model_campo::find($get('campo_id'));
        $tipo = $get('tipo');
        $tipo = $tipo instanceof TipoComponente ? $tipo : TipoComponente::tryFrom((string) $tipo);

        return $campo === null || $tipo === null ? null : $tipo->mascaras($campo);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->columns([
                TextColumn::make('nome')->label('Nome'),
                TextColumn::make('tipo')->label('Tipo')->badge(),
                TextColumn::make('campo.nome_fisico')->label('Campo'),
                TextColumn::make('grupo.nome')->label('Grupo')->placeholder('—'),
                TextColumn::make('tab.nome')->label('Tab page')->placeholder('—'),
                IconColumn::make('obrigatorio')->label('Obrigatório')->boolean(),
                IconColumn::make('somente_leitura')->label('Somente leitura')->boolean(),
                IconColumn::make('invisivel')->label('Invisível')->boolean(),
            ])
            ->reorderable('ordem')
            ->paginated(false)
            ->emptyStateHeading('Nenhum componente')
            ->headerActions([
                CreateAction::make()->mutateDataUsing(fn (array $data): array => $this->normalizar($data)),
            ])
            ->recordActions([
                EditAction::make()->mutateDataUsing(fn (array $data): array => $this->normalizar($data)),
                DeleteAction::make(),
            ]);
    }

    /**
     * Campos da tabela do gerenciamento que ainda não têm componente.
     *
     * @return array<int, string>
     */
    private function camposDisponiveis(?est_model_formulario_campo $atual): array
    {
        $usados = $this->getOwnerRecord()->componentes()
            ->when($atual, fn ($query) => $query->whereKeyNot($atual->id))
            ->pluck('campo_id');

        return $this->getOwnerRecord()->gerenciamento->tabela->campos()
            ->whereNotIn('id', $usados)
            ->orderBy('id')
            ->get()
            ->filter(fn (est_model_campo $campo): bool => TipoComponente::compativeis($campo) !== [])
            ->mapWithKeys(fn (est_model_campo $campo): array => [$campo->id => $campo->titulo])
            ->all();
    }

    /**
     * Dentro de um grupo, a tab page é a do grupo; o que não pode ser preenchido
     * não é obrigatório.
     *
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function normalizar(array $dados): array
    {
        if (filled($dados['grupo_campo_id'] ?? null)) {
            $dados['tab_id'] = null;
        }

        if (($dados['somente_leitura'] ?? false) || ($dados['invisivel'] ?? false)) {
            $dados['obrigatorio'] = false;
        }

        $dados['mascara'] ??= null;

        return $dados;
    }
}
