<?php

namespace App\Filament\Resources\Gerenciamentos\Schemas;

use App\Actions\GerarControllerDaTela;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Livewire\Component;

class GerenciamentoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tabela_id')
                    ->label('Tabela')
                    ->required()
                    ->options(fn (): array => est_model_tabela::query()->orderBy('sigla')->orderBy('nome')->get()
                        ->mapWithKeys(fn (est_model_tabela $tabela): array => [$tabela->id => $tabela->nomeFisico()])
                        ->all())
                    ->searchable()
                    // Trocar a tabela invalidaria as colunas e os filtros já configurados.
                    ->disabledOn('edit')
                    ->visible(fn (Component $livewire): bool => ! $livewire instanceof RelationManager),

                TextInput::make('nome')
                    ->label('Nome')
                    ->required()
                    ->maxLength(60)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        if (blank($get('titulo'))) {
                            $set('titulo', Str::headline((string) $state));
                        }
                    })
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, ?est_model_gerenciamento $record, Component $livewire, Get $get): Unique => $rule->where(
                        'tabela_id',
                        $record?->tabela_id ?? ($livewire instanceof RelationManager ? $livewire->getOwnerRecord()->getKey() : $get('tabela_id')),
                    )),

                TextInput::make('titulo')
                    ->label('Título')
                    ->required()
                    ->maxLength(100)
                    ->helperText('Aparece no topo da tela.'),

                TextInput::make('controller')
                    ->label('Controller')
                    ->maxLength(150)
                    ->regex(GerarControllerDaTela::REGRA_GERENCIAMENTO)
                    ->unique(ignoreRecord: true)
                    ->required(fn (?est_model_gerenciamento $record): bool => $record !== null)
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText('Em branco, o nome é sugerido ao criar.'),
            ]);
    }
}
