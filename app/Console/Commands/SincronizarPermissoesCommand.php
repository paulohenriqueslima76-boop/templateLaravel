<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\SincronizarPermissoes;
use App\Jobs\SetupTenantPermissions;
use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Once;

#[Signature('permissoes:sincronizar')]
#[Description('Atualiza as permissões do Shield no banco pai e em todas as empresas, sem tocar nas policies')]
class SincronizarPermissoesCommand extends Command
{
    public function handle(SincronizarPermissoes $permissoes): int
    {
        Once::flush();
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);
        $permissoes->noBancoAtual();
        $this->info('Banco pai sincronizado.');

        foreach (Tenant::all() as $tenant) {
            SetupTenantPermissions::dispatchSync($tenant);
            $this->info("Empresa {$tenant->getTenantKey()} sincronizada.");
        }

        return self::SUCCESS;
    }
}
