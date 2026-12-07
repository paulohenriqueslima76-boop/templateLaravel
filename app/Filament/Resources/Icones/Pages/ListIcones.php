<?php

namespace App\Filament\Resources\Icones\Pages;

use App\Filament\Resources\Icones\IconeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListIcones extends ListRecords
{
    protected static string $resource = IconeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
