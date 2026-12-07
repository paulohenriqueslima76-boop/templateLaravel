<?php

namespace App\Filament\Resources\Formularios;

use App\Filament\Concerns\PertenceAoModulo;
use App\Filament\Resources\Formularios\Pages\CreateFormulario;
use App\Filament\Resources\Formularios\Pages\ListFormularios;
use App\Filament\Resources\Formularios\Tables\FormulariosTable;
use App\Models\est_model_modulo;
use Filament\Tables\Table;
use App\Filament\Resources\Gerenciamentos\GerenciamentoResource;
use App\Filament\Resources\Gerenciamentos\RelationManagers\GruposRelationManager;
use App\Filament\Resources\Formularios\Pages\EditFormulario;
use App\Filament\Resources\Formularios\RelationManagers\BotoesRelationManager;
use App\Filament\Resources\Formularios\RelationManagers\ComponentesRelationManager;
use App\Filament\Resources\Formularios\RelationManagers\GruposDeCampoRelationManager;
use App\Filament\Resources\Formularios\RelationManagers\TabsRelationManager;
use App\Filament\Resources\Formularios\Schemas\FormularioForm;
use App\Models\est_model_formulario;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

/**
 * Formulários. Também podem ser criados pela aba Formulários do gerenciamento.
 */
class FormularioResource extends Resource
{
    use PertenceAoModulo;

    protected static ?string $model = est_model_formulario::class;

    protected static ?string $slug = 'formularios';

    protected static ?string $modelLabel = 'formulário';

    protected static ?string $pluralModelLabel = 'formulários';

    protected static ?string $recordTitleAttribute = 'nome';

    protected static ?int $navigationSort = 5;

    public static function siglaDoModulo(): string
    {
        return est_model_modulo::SIGLA_ESTRUTURA;
    }

    public static function form(Schema $schema): Schema
    {
        return FormularioForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormulariosTable::configure($table);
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
            'index' => ListFormularios::route('/'),
            'create' => CreateFormulario::route('/create'),
            'edit' => EditFormulario::route('/{record}/edit'),
        ];
    }
}
