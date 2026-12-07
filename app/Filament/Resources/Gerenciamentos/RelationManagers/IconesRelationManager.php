<?php

namespace App\Filament\Resources\Gerenciamentos\RelationManagers;

use App\Filament\Resources\Icones\Schemas\IconeForm;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Ícones que levam a esta tela, cada um dentro de um módulo.
 */
class IconesRelationManager extends RelationManager
{
    protected static string $relationship = 'icones';

    protected static ?string $title = 'Ícones';

    protected static ?string $modelLabel = 'ícone';

    protected static ?string $pluralModelLabel = 'ícones';

    public function form(Schema $schema): Schema
    {
        return IconeForm::configure($schema);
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
