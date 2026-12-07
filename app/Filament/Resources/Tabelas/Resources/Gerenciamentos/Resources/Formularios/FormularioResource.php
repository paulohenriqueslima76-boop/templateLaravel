<?php

namespace App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios;

use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\GerenciamentoResource;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\GruposRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\Pages\EditFormulario;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\RelationManagers\BotoesRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\RelationManagers\ComponentesRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\RelationManagers\GruposDeCampoRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\RelationManagers\TabsRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\Schemas\FormularioForm;
use App\Models\est_model_formulario;
use Filament\Resources\ParentResourceRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

/**
 * Configuração de um formulário, aberta a partir da aba Formulários do gerenciamento.
 */
class FormularioResource extends Resource
{
    protected static ?string $model = est_model_formulario::class;

    protected static ?string $slug = 'formularios';

    protected static ?string $modelLabel = 'formulário';

    protected static ?string $pluralModelLabel = 'formulários';

    protected static ?string $recordTitleAttribute = 'nome';

    public static function getParentResourceRegistration(): ?ParentResourceRegistration
    {
        return GerenciamentoResource::asParent()
            ->relationship('formularios')
            ->inverseRelationship('gerenciamento');
    }

    public static function form(Schema $schema): Schema
    {
        return FormularioForm::configure($schema);
    }

    public static function getRelations(): array
    {
        return [
            'componentes' => ComponentesRelationManager::class,
            'tabs' => TabsRelationManager::class,
            'gruposDeCampo' => GruposDeCampoRelationManager::class,
            'botoes' => BotoesRelationManager::class,
            'grupos' => GruposRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditFormulario::route('/{record}/edit'),
        ];
    }
}
