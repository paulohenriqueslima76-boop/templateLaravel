<?php

namespace App\Filament\Resources\Gerenciamentos\Pages;

use App\Filament\Concerns\ComAbaGeral;
use App\Filament\Resources\Gerenciamentos\GerenciamentoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGerenciamento extends CreateRecord
{
    use ComAbaGeral;

    protected static string $resource = GerenciamentoResource::class;
}
