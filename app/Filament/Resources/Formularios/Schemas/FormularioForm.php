<?php

namespace App\Filament\Resources\Formularios\Schemas;

use App\Actions\GerarControllerDaTela;
use App\Modulos\est\Models\est_model_formulario;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Livewire\Component;

class FormularioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('gerenciamento_id')
                    ->label('Gerenciamento')
                    ->required()
                    ->relationship('gerenciamento', 'titulo')
                    ->searchable()
                    ->preload()
                    // Trocar o gerenciamento invalidaria os componentes já configurados.
                    ->disabledOn('edit')
                    ->visible(fn (Component $livewire): bool => ! $livewire instanceof RelationManager),

                TextInput::make('nome')
                    ->label('Nome')
                    ->required()
                    ->maxLength(100)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        if (blank($get('nome_fisico'))) {
                            $set('nome_fisico', Str::upper(Str::slug((string) $state, '_')));
                        }
                    }),

                TextInput::make('nome_fisico')
                    ->label('Nome físico')
                    ->required()
                    ->maxLength(60)
                    ->regex('/^[A-Za-z][A-Za-z0-9_]*$/')
                    ->mutateStateForValidationUsing(fn (?string $state): string => mb_strtoupper((string) $state))
                    ->dehydrateStateUsing(fn (string $state): string => mb_strtoupper($state))
                    ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, ?est_model_formulario $record, Component $livewire, Get $get): Unique => $rule->where(
                        'gerenciamento_id',
                        $record?->gerenciamento_id ?? ($livewire instanceof RelationManager ? $livewire->getOwnerRecord()->getKey() : $get('gerenciamento_id')),
                    )),

                TextInput::make('quantidade_colunas')
                    ->label('Quantidade de colunas')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(4)
                    ->default(2),

                TextInput::make('controller')
                    ->label('Controller')
                    ->maxLength(150)
                    ->regex(GerarControllerDaTela::REGRA_FORMULARIO)
                    ->unique(ignoreRecord: true)
                    ->required(fn (?est_model_formulario $record): bool => $record !== null)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText('Em branco, o nome é sugerido ao criar.'),
            ]);
    }
}
