<?php

namespace App\Filament\Resources\Tabelas\Schemas;

use App\Actions\GerarArquivosDaTabela;
use App\Enums\Destino;
use App\Enums\TipoTabela;
use App\Modulos\est\Models\est_model_modulo;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

class TabelaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Tabela')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('sigla')
                            ->label('Módulo')
                            ->helperText('A sigla dele vai no nome da tabela, e os arquivos ficam na pasta dele.')
                            ->required()
                            ->options(fn (?est_model_tabela $record): array => self::siglas($record))
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation): void {
                                if ($operation !== 'create') {
                                    return;
                                }

                                $modulo = est_model_modulo::query()->where('sigla', Str::upper((string) $state))->first();

                                if ($modulo !== null) {
                                    $set('destino', $modulo->destino->value);
                                }

                                self::preencherArquivos($get, $set);
                            })
                            ->disabled(fn (?est_model_tabela $record): bool => $record?->padrao ?? false),

                        TextInput::make('nome')
                            ->label('Nome')
                            ->helperText('A tabela no banco se chama sigla_nome.')
                            ->required()
                            ->maxLength(50)
                            ->live(onBlur: true)
                            ->mutateStateForValidationUsing(fn (?string $state): string => self::normalizar($state))
                            ->dehydrateStateUsing(fn (?string $state): string => self::normalizar($state))
                            ->regex(GerarArquivosDaTabela::REGRA_NOME)
                            ->unique(
                                ignoreRecord: true,
                                modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('sigla', self::normalizar($get('sigla'))),
                            )
                            ->afterStateUpdated(function (Get $get, Set $set, string $operation): void {
                                if ($operation === 'create') {
                                    self::preencherArquivos($get, $set);
                                }
                            })
                            ->disabled(fn (?est_model_tabela $record): bool => $record?->padrao ?? false),

                        Select::make('tipo')
                            ->label('Tipo')
                            ->required()
                            ->options(TipoTabela::class)
                            ->default(TipoTabela::Cadastro),

                        Select::make('destino')
                            ->label('Onde criar a tabela')
                            ->required()
                            ->options(Destino::class)
                            ->default(Destino::Pai)
                            ->disabled(fn (?est_model_tabela $record): bool => $record?->padrao ?? false),

                        self::campoDeArquivo('model', 'Model', 'Models'),

                        self::campoDeArquivo('controller', 'Controller', 'Controllers'),
                    ]),
            ]);
    }

    private static function campoDeArquivo(string $nome, string $rotulo, string $pasta): TextInput
    {
        return TextInput::make($nome)
            ->label($rotulo)
            ->helperText(fn (Get $get): string => 'Nome do arquivo em app/Modulos/'.(self::normalizar($get('sigla')) ?: '{módulo}')."/{$pasta}.")
            ->required()
            ->maxLength(100)
            ->regex(GerarArquivosDaTabela::REGRA_CLASSE)
            ->unique(ignoreRecord: true)
            ->disabled(fn (?est_model_tabela $record): bool => $record?->padrao ?? false);
    }

    /**
     * Siglas dos módulos, em minúsculas. A de uma tabela existente continua na
     * lista mesmo que o módulo dela tenha sido excluído.
     *
     * @return array<string, string>
     */
    private static function siglas(?est_model_tabela $tabela): array
    {
        $siglas = est_model_modulo::query()->orderBy('id')->get()
            ->mapWithKeys(fn (est_model_modulo $modulo): array => [Str::lower($modulo->sigla) => "{$modulo->nome} ({$modulo->sigla})"])
            ->all();

        return $tabela === null ? $siglas : $siglas + [$tabela->sigla => $tabela->sigla];
    }

    private static function preencherArquivos(Get $get, Set $set): void
    {
        $sigla = self::normalizar($get('sigla'));
        $nome = self::normalizar($get('nome'));

        if ($sigla === '' || $nome === '') {
            return;
        }

        $set('model', "{$sigla}_model_{$nome}");
        $set('controller', "{$sigla}_controller_{$nome}");
    }

    private static function normalizar(?string $valor): string
    {
        return Str::slug((string) $valor, '_');
    }
}
