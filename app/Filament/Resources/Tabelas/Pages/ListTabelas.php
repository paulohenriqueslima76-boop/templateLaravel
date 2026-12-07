<?php

namespace App\Filament\Resources\Tabelas\Pages;

use App\Filament\Resources\Tabelas\TabelaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTabelas extends ListRecords
{
    protected static string $resource = TabelaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
