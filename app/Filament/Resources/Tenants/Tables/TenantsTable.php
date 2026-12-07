<?php

namespace App\Filament\Resources\Tenants\Tables;

use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('id')
                    ->label('Identificador')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('created_at')
                    ->label('Criada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('openPanel')
                    ->label('Abrir painel')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Tenant $record): string => route('filament.app.pages.dashboard', ['tenant' => $record->getTenantKey()]))
                    ->openUrlInNewTab(),
                EditAction::make(),
            ]);
        // Sem exclusão em massa de propósito: excluir uma empresa apaga o banco dela.
    }
}
