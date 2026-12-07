<?php

namespace App\Filament\Resources\Icones\Pages;

use App\Filament\Concerns\ComAbaGeral;
use App\Filament\Resources\Icones\IconeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateIcone extends CreateRecord
{
    use ComAbaGeral;

    protected static string $resource = IconeResource::class;
}
