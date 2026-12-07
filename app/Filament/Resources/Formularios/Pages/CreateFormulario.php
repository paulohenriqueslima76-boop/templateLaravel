<?php

namespace App\Filament\Resources\Formularios\Pages;

use App\Filament\Concerns\ComAbaGeral;
use App\Filament\Resources\Formularios\FormularioResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFormulario extends CreateRecord
{
    use ComAbaGeral;

    protected static string $resource = FormularioResource::class;
}
