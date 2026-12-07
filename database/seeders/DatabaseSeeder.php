<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Deixa uma instalação nova pronta para uso: os cadastros da estrutura, as
     * telas dela, as permissões do Shield, o papel super_admin e o primeiro
     * administrador. Pode ser executado várias vezes.
     */
    public function run(): void
    {
        $senha = config('admin.password') ?: (app()->isProduction() ? null : 'password');

        if ($senha === null) {
            throw new RuntimeException('Defina ADMIN_PASSWORD no .env antes de rodar o seeder em produção.');
        }

        $this->call([EstruturaSeeder::class, TelasDaEstruturaSeeder::class]);

        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);

        User::query()
            ->firstOrCreate(['email' => config('admin.email')], ['name' => config('admin.name'), 'password' => $senha])
            ->assignRole(config('filament-shield.super_admin.name'));
    }
}
