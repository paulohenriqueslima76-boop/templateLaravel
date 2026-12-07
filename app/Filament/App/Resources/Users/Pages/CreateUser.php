<?php

namespace App\Filament\App\Resources\Users\Pages;

use App\Filament\App\Resources\Users\UserResource;
use App\Filament\Concerns\ComAbaGeral;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    use ComAbaGeral;

    protected static string $resource = UserResource::class;
}
