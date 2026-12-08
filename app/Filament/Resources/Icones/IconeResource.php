<?php

namespace App\Filament\Resources\Icones;

use App\Filament\Concerns\PertenceAoModulo;
use App\Filament\Resources\Icones\Pages\CreateIcone;
use App\Filament\Resources\Icones\Pages\EditIcone;
use App\Filament\Resources\Icones\Pages\ListIcones;
use App\Filament\Resources\Icones\Schemas\IconeForm;
use App\Filament\Resources\Icones\Tables\IconesTable;
use App\Modulos\est\Models\est_model_gerenciamento_icone;
use App\Modulos\est\Models\est_model_modulo;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

/**
 * Ícones dos módulos. Também podem ser criados pela aba Ícones do gerenciamento.
 */
class IconeResource extends Resource
{
    use PertenceAoModulo;

    protected static ?string $model = est_model_gerenciamento_icone::class;

    protected static ?string $slug = 'icones';

    protected static ?string $modelLabel = 'ícone';

    protected static ?string $pluralModelLabel = 'ícones';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 4;

    public static function siglaDoModulo(): string
    {
        return est_model_modulo::SIGLA_ESTRUTURA;
    }

    public static function form(Schema $schema): Schema
    {
        return IconeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return IconesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListIcones::route('/'),
            'create' => CreateIcone::route('/create'),
            'edit' => EditIcone::route('/{record}/edit'),
        ];
    }
}
