<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers;

use App\Actions\ExecutarBotao;
use App\Filament\Concerns\TemSeletorDeIcone;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Botões do topo da tela. Cada um chama uma função do controller da tabela.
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
                    Tab::make('Dados')
                        ->columns(2)
                        ->schema([
                            TextInput::make('nome')
                                ->label('Nome')
                                ->required()
                                ->maxLength(60)
                                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('gerenciamento_id', $this->getOwnerRecord()->getKey())),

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

                            TextInput::make('action')
                                ->label('Action')
                                ->required()
                                ->maxLength(60)
                                ->regex(ExecutarBotao::REGRA_ACTION)
                                ->live(onBlur: true)
                                ->datalist(fn (): array => $this->funcoes())
                                ->helperText(fn (?string $state): string => $this->ajudaDaAction($state))
                                ->columnSpanFull(),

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
                        ]),

                    Tab::make('Parâmetros')
                        ->schema([
                            Toggle::make('multiplo')
                                ->label('Múltiplo')
                                ->helperText('Aceita mais de um registro selecionado ao mesmo tempo.'),

                            Toggle::make('obrigatorio_selecao')
                                ->label('Obrigatório seleção')
                                ->default(true)
                                ->helperText('O botão só é habilitado com um registro selecionado.'),
                        ]),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('titulo')
            ->columns([
                TextColumn::make('titulo')->label('Título'),
                TextColumn::make('action')->label('Action')->badge(),
                TextColumn::make('grupo.nome')->label('Grupo')->placeholder('—'),
                IconColumn::make('multiplo')->label('Múltiplo')->boolean(),
                IconColumn::make('obrigatorio_selecao')->label('Obrigatório seleção')->boolean(),
            ])
            ->reorderable('ordem')
            ->paginated(false)
            ->emptyStateHeading('Nenhum botão')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /**
     * @return list<string>
     */
    private function funcoes(): array
    {
        return app(ExecutarBotao::class)->funcoesDisponiveis($this->getOwnerRecord()->tabela);
    }

    private function ajudaDaAction(?string $action): string
    {
        $controller = $this->getOwnerRecord()->tabela->controller;

        if (blank($action)) {
            return "Nome de uma função de {$controller}.";
        }

        return in_array($action, $this->funcoes(), true)
            ? "Função encontrada em {$controller}."
            : "Ainda não existe em {$controller}. Crie: public function {$action}(Collection \$registros)";
    }
}
