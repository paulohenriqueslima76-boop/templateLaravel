<?php

namespace App\Filament\Resources\Modulos\Pages;

use App\Filament\Concerns\ComAbaGeral;
use App\Filament\Resources\Modulos\ModuloResource;
use Filament\Resources\Pages\CreateRecord;

class CreateModulo extends CreateRecord
{
    use ComAbaGeral;

    protected static string $resource = ModuloResource::class;
}
