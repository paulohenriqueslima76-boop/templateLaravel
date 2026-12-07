<?php

namespace App\Filament\Resources\Gerenciamentos\Pages;

use App\Filament\Resources\Gerenciamentos\GerenciamentoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGerenciamentos extends ListRecords
{
    protected static string $resource = GerenciamentoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
