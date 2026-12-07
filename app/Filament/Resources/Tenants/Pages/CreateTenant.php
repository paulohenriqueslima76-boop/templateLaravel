<?php

namespace App\Filament\Resources\Tenants\Pages;

use App\Filament\Concerns\ComAbaGeral;
use App\Filament\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Spatie\Permission\Models\Role;

class CreateTenant extends CreateRecord
{
    use ComAbaGeral;

    protected static string $resource = TenantResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $admin = Arr::only($data, ['admin_name', 'admin_email', 'admin_password']);

        // Criar o tenant dispara TenantCreated, que cria o banco, roda as
        // migrations de database/migrations/tenant e cria as permissões do
        // Shield (TenancyServiceProvider).
        $tenant = Tenant::create(Arr::except($data, array_keys($admin)));

        // Executa dentro do banco da empresa.
        $tenant->run(function () use ($admin): void {
            $user = User::create([
                'name' => $admin['admin_name'],
                'email' => $admin['admin_email'],
                'password' => $admin['admin_password'], // o cast `hashed` do User faz o hash
            ]);

            $user->assignRole(Role::findByName(config('filament-shield.super_admin.name'), 'tenant'));
        });

        return $tenant;
    }
}
