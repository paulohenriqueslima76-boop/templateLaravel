<?php

namespace App\Filament\Resources\Icones\Pages;

use App\Filament\Concerns\ComAbaGeral;
use App\Filament\Resources\Icones\IconeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditIcone extends EditRecord
{
    use ComAbaGeral;

    protected static string $resource = IconeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
