<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\SincronizarPermissoes;
use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Once;
use Stancl\Tenancy\Contracts\TenantWithDatabase;

/**
 * Cria, no banco da empresa, as permissões do Shield para o painel /app/{tenant}
 * e o papel `super_admin` (guard `tenant`) com todas elas.
 *
 * Roda na criação da empresa (TenancyServiceProvider). Para atualizar empresas
 * existentes depois de criar novos resources: php artisan permissoes:sincronizar
 */
class SetupTenantPermissions implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public TenantWithDatabase $tenant) {}

    public function handle(): void
    {
        // `shield:generate --panel=app` troca o painel atual do Filament. Como este
        // job roda dentro da requisição do painel /admin (cadastro de empresa),
        // o painel anterior precisa ser restaurado para os redirects funcionarem.
        $previousPanel = Filament::getCurrentPanel();

        // O Shield memoriza (once()) a lista de resources do primeiro painel lido
        // no processo; sem limpar, a empresa receberia as permissões do /admin.
        Once::flush();

        try {
            $this->tenant->run(function (): void {
                Artisan::call('shield:generate', [
                    '--all' => true,
                    '--panel' => 'app',
                    '--option' => 'permissions',
                ]);

                // Tabelas e formulários cadastrados antes da empresa.
                app(SincronizarPermissoes::class)->noBancoAtual();
            });
        } finally {
            Once::flush();

            if ($previousPanel) {
                Filament::setCurrentPanel($previousPanel);
            }
        }
    }
}
