<?php

namespace App\Filament\Resources\Icones\Schemas;

use App\Filament\Concerns\TemSeletorDeIcone;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_modulo;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;
use Livewire\Component;

/**
 * Usado pelo cadastro de ícones e pela aba Ícones do gerenciamento, que já sabe
 * de qual tela é o ícone.
 */
class IconeForm
{
    use TemSeletorDeIcone;

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('gerenciamento_id')
                ->label('Gerenciamento')
                ->required()
                ->relationship('gerenciamento', 'titulo')
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function (Get $get, Set $set, mixed $state): void {
                    if (blank($get('nome'))) {
                        $set('nome', mb_substr((string) est_model_gerenciamento::query()->whereKey($state)->value('titulo'), 0, 60));
                    }
                })
                ->helperText('Tela que o ícone abre.')
                ->visible(fn (Component $livewire): bool => ! $livewire instanceof RelationManager),

            Select::make('modulo_id')
                ->label('Módulo')
                ->required()
                ->options(fn (): array => est_model_modulo::query()->orderBy('nome')->pluck('nome', 'id')->all())
                ->live()
                ->helperText('O ícone aparece no menu e na página deste módulo.'),

            TextInput::make('nome')
                ->label('Nome')
                ->required()
                ->maxLength(60)
                ->default(fn (Component $livewire): ?string => $livewire instanceof RelationManager
                    ? mb_substr($livewire->getOwnerRecord()->titulo, 0, 60)
                    : null)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('modulo_id', $get('modulo_id'))),

            self::seletorDeIcone(),

            ColorPicker::make('cor')
                ->label('Cor')
                ->required()
                ->default('#6366f1')
                ->regex('/^#[0-9a-fA-F]{6}$/'),
        ]);
    }
}
