<?php

namespace App\Filament\Resources\Gerenciamentos\RelationManagers;

use App\Actions\ExecutarBotao;
use App\Filament\Concerns\TemSeletorDeIcone;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_gerenciamento;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Botões do topo da tela. Cada um chama uma função do controller da tela ou da
 * tabela, ou abre um formulário.
 */
class BotoesRelationManager extends RelationManager
{
    use TemSeletorDeIcone;

    protected static string $relationship = 'botoes';

    protected static ?string $title = 'Botões';

    protected static ?string $modelLabel = 'botão';

    protected static ?string $pluralModelLabel = 'botões';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make()
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Geral')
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
    protected function dados(): array
    {
        return [
            TextInput::make('nome')
                ->label('Nome')
                ->required()
                ->maxLength(60)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where($this->getOwnerRecord()->botoes()->getForeignKeyName(), $this->getOwnerRecord()->getKey())),

            TextInput::make('titulo')
                ->label('Título')
                ->required()
                ->maxLength(100)
                ->helperText('Texto exibido no botão.'),

            self::seletorDeIcone(),

            ColorPicker::make('cor')
                ->label('Cor')
                ->required()
                ->default('#6366f1')
                ->regex('/^#[0-9a-fA-F]{6}$/'),

            ...$this->oQueOBotaoFaz(),

            Select::make('grupo_botao_id')
                ->label('Grupo')
                ->placeholder('Sem grupo (botão solto)')
                ->options(fn (): array => $this->getOwnerRecord()->grupos()->pluck('nome', 'id')->all()),

            TextInput::make('ordem')
                ->label('Ordem')
                ->required()
                ->integer()
                ->minValue(0)
                ->default(fn (): int => (int) $this->getOwnerRecord()->botoes()->max('ordem') + 1),
        ];
    }

    /**
     * No gerenciamento o botão chama uma função ou abre um formulário.
     *
     * @return list<Component>
     */
    protected function oQueOBotaoFaz(): array
    {
        return [
            Select::make('formulario_id')
                ->label('Abrir formulário')
                ->placeholder('Não abre formulário (usa a action)')
                ->options(fn (): array => $this->getOwnerRecord()->formularios()->pluck('nome', 'id')->all())
                ->live()
                ->helperText('Com seleção obrigatória abre o registro marcado; sem ela, abre em branco.')
                ->columnSpanFull(),

            $this->campoDaAction()
                ->visible(fn (Get $get): bool => blank($get('formulario_id'))),
        ];
    }

    protected function campoDaAction(): TextInput
    {
        return TextInput::make('action')
            ->label('Action')
            ->required()
            ->maxLength(60)
            ->regex(ExecutarBotao::REGRA_ACTION)
            ->live(onBlur: true)
            ->datalist(fn (): array => $this->funcoes())
            ->helperText(fn (?string $state): string => $this->ajudaDaAction($state))
            ->columnSpanFull();
    }

    /**
     * @return list<Component>
     */
    protected function parametros(): array
    {
        return [
            Toggle::make('multiplo')
                ->label('Múltiplo')
                ->helperText('Aceita mais de um registro selecionado ao mesmo tempo. Não se aplica a botão que abre formulário.')
                ->disabled(fn (Get $get): bool => filled($get('formulario_id'))),

            Toggle::make('obrigatorio_selecao')
                ->label('Obrigatório seleção')
                ->default(true)
                ->helperText('O botão só é habilitado com um registro selecionado.'),
        ];
    }

    /**
     * Um botão que abre formulário não tem action nem aceita vários registros.
     *
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    protected function normalizar(array $dados): array
    {
        return filled($dados['formulario_id'] ?? null)
            ? [...$dados, 'action' => null, 'multiplo' => false]
            : $dados;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('titulo')
            ->columns($this->colunas())
            ->reorderable('ordem')
            ->paginated(false)
            ->emptyStateHeading('Nenhum botão')
            ->headerActions([
                CreateAction::make()->mutateDataUsing(fn (array $data): array => $this->normalizar($data)),
            ])
            ->recordActions([
                EditAction::make()->mutateDataUsing(fn (array $data): array => $this->normalizar($data)),
                DeleteAction::make(),
            ]);
    }

    /**
     * @return list<Column>
     */
    protected function colunas(): array
    {
        return [
            TextColumn::make('titulo')->label('Título'),
            TextColumn::make('action')->label('Action')->badge()->placeholder('—'),
            TextColumn::make('formulario.nome')->label('Abre formulário')->placeholder('—'),
            TextColumn::make('grupo.nome')->label('Grupo')->placeholder('—'),
            IconColumn::make('multiplo')->label('Múltiplo')->boolean(),
            IconColumn::make('obrigatorio_selecao')->label('Obrigatório seleção')->boolean(),
        ];
    }

    /**
     * @return list<string>
     */
    private function funcoes(): array
    {
        return array_keys(app(ExecutarBotao::class)->funcoesDisponiveis($this->tela()));
    }

    private function ajudaDaAction(?string $action): string
    {
        $controller = $this->tela()->controller;

        if (blank($action)) {
            return "Nome de uma função de {$controller} ou do controller da tabela.";
        }

        $classe = app(ExecutarBotao::class)->funcoesDisponiveis($this->tela())[$action] ?? null;

        return $classe !== null
            ? 'Função encontrada em '.class_basename($classe).'.'
            : "Ainda não existe. Crie em {$controller}: public function {$action}(Collection \$registros)";
    }

    private function tela(): est_model_gerenciamento|est_model_formulario
    {
        return $this->getOwnerRecord();
    }
}
