<?php

namespace App\Filament\Resources\Gerenciamentos;

use App\Filament\Concerns\PertenceAoModulo;
use App\Filament\Resources\Gerenciamentos\Pages\CreateGerenciamento;
use App\Filament\Resources\Gerenciamentos\Pages\ListGerenciamentos;
use App\Filament\Resources\Gerenciamentos\Tables\GerenciamentosTable;
use App\Models\est_model_modulo;
use Filament\Tables\Table;
use App\Filament\Resources\Gerenciamentos\Pages\EditGerenciamento;
use App\Filament\Resources\Gerenciamentos\RelationManagers\BotoesRelationManager;
use App\Filament\Resources\Gerenciamentos\RelationManagers\CamposRelationManager;
use App\Filament\Resources\Gerenciamentos\RelationManagers\FiltrosRelationManager;
use App\Filament\Resources\Gerenciamentos\RelationManagers\FormulariosRelationManager;
use App\Filament\Resources\Gerenciamentos\RelationManagers\GruposRelationManager;
use App\Filament\Resources\Gerenciamentos\RelationManagers\IconesRelationManager;
use App\Filament\Resources\Gerenciamentos\Schemas\GerenciamentoForm;
use App\Filament\Resources\Tabelas\TabelaResource;
use App\Models\est_model_gerenciamento;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

/**
 * Telas de data grid. Também podem ser criadas pela aba Gerenciamento da tabela.
 */
class GerenciamentoResource extends Resource
{
    use PertenceAoModulo;

    protected static ?string $model = est_model_gerenciamento::class;

    protected static ?string $slug = 'gerenciamentos';

    protected static ?string $modelLabel = 'gerenciamento';

    protected static ?string $pluralModelLabel = 'gerenciamentos';

    protected static ?string $recordTitleAttribute = 'titulo';

    protected static ?int $navigationSort = 3;

    public static function siglaDoModulo(): string
    {
        return est_model_modulo::SIGLA_ESTRUTURA;
    }

    public static function form(Schema $schema): Schema
    {
        return GerenciamentoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GerenciamentosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            'campos' => CamposRelationManager::class,
            'filtros' => FiltrosRelationManager::class,
            'botoes' => BotoesRelationManager::class,
            'grupos' => GruposRelationManager::class,
            'formularios' => FormulariosRelationManager::class,
            'icones' => IconesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGerenciamentos::route('/'),
            'create' => CreateGerenciamento::route('/create'),
            'edit' => EditGerenciamento::route('/{record}/edit'),
        ];
    }
}
