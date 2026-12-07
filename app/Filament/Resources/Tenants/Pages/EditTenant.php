<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Concerns\ComAbaGeral;
use App\Filament\Resources\Tenants\TenantResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTenant extends EditRecord
{
    use ComAbaGeral;

    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription('Isso apaga a empresa e o banco de dados dela, com todos os dados. Não dá para desfazer.'),
        ];
    }
}
