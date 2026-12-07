<?php

namespace App\Filament\Resources\Tabelas\Pages;

use App\Filament\Concerns\ComAbaGeral;
use App\Filament\Resources\Tabelas\TabelaResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTabela extends CreateRecord
{
    use ComAbaGeral;

    protected static string $resource = TabelaResource::class;
}
