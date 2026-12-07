<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers;

use App\Filament\Concerns\TemSeletorDeIcone;
use App\Models\est_model_modulo;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * Ícones que levam a esta tela, cada um dentro de um módulo.
 */
class IconesRelationManager extends RelationManager
{
    use TemSeletorDeIcone;

    protected static string $relationship = 'icones';

    protected static ?string $title = 'Ícones';

    protected static ?string $modelLabel = 'ícone';

    protected static ?string $pluralModelLabel = 'ícones';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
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
                ->default(fn (): string => mb_substr($this->getOwnerRecord()->titulo, 0, 60))
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('modulo_id', $get('modulo_id'))),

            self::seletorDeIcone(),

            ColorPicker::make('cor')
                ->label('Cor')
                ->required()
                ->default('#6366f1')
                ->regex('/^#[0-9a-fA-F]{6}$/'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nome')
            ->columns([
                IconColumn::make('icone')->label('Ícone')->icon(fn (string $state): string => $state),
                TextColumn::make('nome')->label('Nome'),
                ColorColumn::make('cor')->label('Cor'),
                TextColumn::make('modulo.nome')->label('Módulo'),
            ])
            ->paginated(false)
            ->emptyStateHeading('Nenhum ícone')
            ->emptyStateDescription('Sem ícone, a tela não aparece no menu.')
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
