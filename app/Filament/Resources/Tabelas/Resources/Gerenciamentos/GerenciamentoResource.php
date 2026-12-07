<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos;

use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Pages\EditGerenciamento;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\BotoesRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\CamposRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\FiltrosRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\FormulariosRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\GruposRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\IconesRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Schemas\GerenciamentoForm;
use App\Filament\Resources\Tabelas\TabelaResource;
use App\Models\est_model_gerenciamento;
use Filament\Resources\ParentResourceRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

/**
 * Configuração de uma tela de data grid, aberta a partir da aba Gerenciamento da tabela.
 */
class GerenciamentoResource extends Resource
{
    protected static ?string $model = est_model_gerenciamento::class;

    protected static ?string $slug = 'gerenciamentos';

    protected static ?string $modelLabel = 'gerenciamento';

    protected static ?string $pluralModelLabel = 'gerenciamentos';

    protected static ?string $recordTitleAttribute = 'titulo';

    public static function getParentResourceRegistration(): ?ParentResourceRegistration
    {
        return TabelaResource::asParent()
            ->relationship('gerenciamentos')
            ->inverseRelationship('tabela');
    }

    public static function form(Schema $schema): Schema
    {
        return GerenciamentoForm::configure($schema);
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
            'edit' => EditGerenciamento::route('/{record}/edit'),
        ];
    }
}
