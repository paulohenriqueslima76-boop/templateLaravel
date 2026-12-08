<?php

namespace App\Filament\Resources\Modulos;

use App\Filament\Concerns\PertenceAoModulo;
use App\Filament\Resources\Modulos\Pages\CreateModulo;
use App\Filament\Resources\Modulos\Pages\EditModulo;
use App\Filament\Resources\Modulos\Pages\ListModulos;
use App\Filament\Resources\Modulos\Schemas\ModuloForm;
use App\Filament\Resources\Modulos\Tables\ModulosTable;
use App\Modulos\est\Models\est_model_modulo;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class ModuloResource extends Resource
{
    use PertenceAoModulo;

    protected static ?string $model = est_model_modulo::class;

    protected static ?string $modelLabel = 'módulo';

    protected static ?string $pluralModelLabel = 'módulos';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 1;

    public static function siglaDoModulo(): string
    {
        return est_model_modulo::SIGLA_ESTRUTURA;
    }

    public static function form(Schema $schema): Schema
    {
        return ModuloForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ModulosTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListModulos::route('/'),
            'create' => CreateModulo::route('/create'),
            'edit' => EditModulo::route('/{record}/edit'),
        ];
    }
}
