<?php

namespace App\Filament\Resources\Tabelas;

use App\Filament\Concerns\PertenceAoModulo;
use App\Filament\Resources\Tabelas\Pages\CreateTabela;
use App\Filament\Resources\Tabelas\Pages\EditTabela;
use App\Filament\Resources\Tabelas\Pages\ListTabelas;
use App\Filament\Resources\Tabelas\RelationManagers\CamposRelationManager;
use App\Filament\Resources\Tabelas\RelationManagers\GerenciamentosRelationManager;
use App\Filament\Resources\Tabelas\RelationManagers\TraducaoRelationManager;
use App\Filament\Resources\Tabelas\Schemas\TabelaForm;
use App\Filament\Resources\Tabelas\Tables\TabelasTable;
use App\Modulos\est\Models\est_model_modulo;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class TabelaResource extends Resource
{
    use PertenceAoModulo;

    protected static ?string $model = est_model_tabela::class;

    protected static ?string $slug = 'tabelas';

    protected static ?string $modelLabel = 'tabela';

    protected static ?string $pluralModelLabel = 'tabelas';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 2;

    public static function siglaDoModulo(): string
    {
        return est_model_modulo::SIGLA_ESTRUTURA;
    }

    public static function form(Schema $schema): Schema
    {
        return TabelaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TabelasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            'campos' => CamposRelationManager::class,
            'traducao' => TraducaoRelationManager::class,
            'gerenciamentos' => GerenciamentosRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTabelas::route('/'),
            'create' => CreateTabela::route('/create'),
            'edit' => EditTabela::route('/{record}/edit'),
        ];
    }
}
