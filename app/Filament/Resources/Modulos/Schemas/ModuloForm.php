<?php

namespace App\Filament\Resources\Modulos\Schemas;

use App\Enums\Destino;
use App\Filament\Concerns\TemSeletorDeIcone;
use App\Models\est_model_modulo;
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
                            ->alphaNum()
                            ->mutateStateForValidationUsing(fn (?string $state): string => mb_strtoupper((string) $state))
                            ->unique(ignoreRecord: true)
                            ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper($state))
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->disabled(fn (?est_model_modulo $record): bool => $record?->padrao ?? false),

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
