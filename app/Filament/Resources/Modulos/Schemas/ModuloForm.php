<?php

namespace App\Filament\Resources\Modulos\Schemas;

use App\Enums\Destino;
use App\Filament\Concerns\TemSeletorDeIcone;
use App\Modulos\est\Models\est_model_modulo;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ModuloForm
{
    use TemSeletorDeIcone;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Módulo')
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nome')
                            ->label('Nome')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true),

                        TextInput::make('sigla')
                            ->label('Sigla')
                            ->required()
                            ->maxLength(10)
                            // A sigla vira a pasta do módulo em app/Modulos.
                            ->regex('/\A[A-Z][A-Z0-9]*\z/')
                            ->notIn(['BASE'])
                            ->helperText('Letras e números, começando por letra. Vira a pasta do módulo em app/Modulos.')
                            ->mutateStateForValidationUsing(fn (?string $state): string => mb_strtoupper((string) $state))
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper($state))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            // Com tabelas, trocar a sigla as separaria do módulo e da pasta.
                            ->disabled(fn (?est_model_modulo $record): bool => $record !== null
                                && ($record->padrao || est_model_tabela::query()->where('sigla', mb_strtolower($record->sigla))->exists())),

                        Textarea::make('descricao')
                            ->label('Descrição')
                            ->maxLength(500)
                            ->columnSpanFull(),

                        self::seletorDeIcone(),

                        ColorPicker::make('cor')
                            ->label('Cor')
                            ->required()
                            ->default('#6366f1')
                            ->regex('/^#[0-9a-fA-F]{6}$/'),

                        Select::make('destino')
                            ->label('Onde exibir o módulo')
                            ->required()
                            ->options(Destino::class)
                            ->default(Destino::Pai)
                            ->helperText('Banco pai: aparece no painel central. Clientes: aparece no painel das empresas. Ambos: nos dois.')
                            ->disabled(fn (?est_model_modulo $record): bool => $record?->padrao ?? false),
                    ]),
            ]);
    }
}
