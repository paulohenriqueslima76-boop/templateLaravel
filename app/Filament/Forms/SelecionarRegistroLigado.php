<?php

declare(strict_types=1);

namespace App\Filament\Forms;

use App\Modulos\est\Models\est_model_campo;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Lista aberta pela lupa de uma chave estrangeira, com os campos da tradução da
 * tabela ligada.
 */
class SelecionarRegistroLigado
{
    public static function configure(Table $table): Table
    {
        // O argumento vem do componente no servidor (propriedade travada no Livewire).
        $campo = est_model_campo::query()
            ->with(['tabelaLigacao', 'campoLigacao.tabela'])
            ->findOrFail($table->getLivewire()->tableArguments['campo']);

        $colunas = $campo->tabelaLigacao->camposDeTraducao()->with(['tabela', 'componentes'])->get()
            ->reject(fn (est_model_campo $coluna): bool => $coluna->ehSenha())
            ->map(fn (est_model_campo $coluna): TextColumn => TextColumn::make($coluna->coluna())
                ->label($coluna->titulo)
                ->searchable()
                ->sortable());

        return $table
            ->query(fn () => $campo->modelLigado()::query())
            ->columns($colunas->isEmpty() ? [TextColumn::make('id')->label('ID')->searchable()->sortable()] : $colunas->all());
    }
}
