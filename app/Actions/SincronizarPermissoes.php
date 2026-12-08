<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Destino;
use App\Models\Tenant;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_tabela;
use BezhanSalleh\FilamentShield\Support\Utils;
use Closure;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * Mantém no Shield as permissões das tabelas e formulários cadastrados, no banco
 * pai e no de cada empresa, conforme o destino da tabela. O super_admin recebe
 * todas. As tabelas do sistema ficam de fora: são protegidas pelos resources.
 */
class SincronizarPermissoes
{
    public const ACOES = ['ViewAny' => 'ver', 'Create' => 'criar', 'Update' => 'editar', 'Delete' => 'excluir'];

    /**
     * Nome da tabela nas permissões, ou nulo se ela não é controlada aqui.
     */
    public static function assunto(est_model_tabela $tabela, ?string $model = null): ?string
    {
        $model ??= $tabela->model;

        if ($tabela->padrao || est_model_tabela::query()->where('padrao', true)->where('model', $model)->exists()) {
            return null;
        }

        return Str::studly($model);
    }

    public static function doFormulario(int $id): string
    {
        return "View:Formulario{$id}";
    }

    /**
     * Permissões que existem no contexto atual (banco pai ou empresa).
     *
     * @return array<string, string> Nome da permissão => rótulo na tela de papéis.
     */
    public function doContexto(): array
    {
        $destinos = tenancy()->initialized ? Destino::visiveisNosClientes() : Destino::visiveisNoPai();
        $permissoes = [];

        foreach (est_model_tabela::query()->where('padrao', false)->whereIn('destino', $destinos)->orderBy('sigla')->orderBy('nome')->get() as $tabela) {
            if (($assunto = self::assunto($tabela)) === null) {
                continue;
            }

            foreach (self::ACOES as $acao => $rotulo) {
                $permissoes["{$acao}:{$assunto}"] = "{$tabela->nomeFisico()}: {$rotulo}";
            }
        }

        $formularios = est_model_formulario::query()
            ->whereHas('gerenciamento.tabela', fn ($tabela) => $tabela->where('padrao', false)->whereIn('destino', $destinos))
            ->with('gerenciamento')
            ->orderBy('id')
            ->get();

        foreach ($formularios as $formulario) {
            $permissoes[self::doFormulario($formulario->id)] = "Formulário {$formulario->nome} ({$formulario->gerenciamento->titulo})";
        }

        return $permissoes;
    }

    /**
     * Sincroniza o banco pai e o de todas as empresas.
     */
    public function handle(): void
    {
        $this->emTodosOsBancos($this->noBancoAtual(...));
    }

    public function noBancoAtual(): void
    {
        $guard = $this->guard();
        $desejadas = array_keys($this->doContexto());

        if ($desejadas !== []) {
            $permissoes = array_map(fn (string $nome) => Permission::findOrCreate($nome, $guard), $desejadas);
            Role::findOrCreate(Utils::getSuperAdminName(), $guard)->givePermissionTo($permissoes);
        }

        // Sobras: tabela que mudou de destino e formulário que não existe mais.
        $daOutraBase = est_model_tabela::query()
            ->where('padrao', false)
            ->get()
            ->map(fn (est_model_tabela $tabela): ?string => self::assunto($tabela))
            ->filter()
            ->flatMap(fn (string $assunto): array => $this->nomesDaTabela($assunto));

        Permission::query()
            ->where('guard_name', $guard)
            ->whereNotIn('name', $desejadas)
            ->get()
            ->filter(fn (Permission $permissao): bool => $daOutraBase->contains($permissao->name)
                || preg_match('/\AView:Formulario\d+\z/', $permissao->name) === 1)
            ->each
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Tabela excluída.
     */
    public function removerTabela(string $assunto): void
    {
        $this->emTodosOsBancos(function () use ($assunto): void {
            Permission::query()->where('guard_name', $this->guard())->whereIn('name', $this->nomesDaTabela($assunto))->get()->each->delete();
        });
    }

    /**
     * Model renomeado: renomear a permissão mantém os papéis que já a tinham.
     */
    public function renomearTabela(string $de, string $para): void
    {
        $this->emTodosOsBancos(function () use ($de, $para): void {
            foreach (array_keys(self::ACOES) as $acao) {
                Permission::query()->where('guard_name', $this->guard())->where('name', "{$acao}:{$de}")->get()
                    ->each->update(['name' => "{$acao}:{$para}"]);
            }
        });
    }

    /**
     * @return list<string>
     */
    private function nomesDaTabela(string $assunto): array
    {
        return array_map(fn (string $acao): string => "{$acao}:{$assunto}", array_keys(self::ACOES));
    }

    private function guard(): string
    {
        return tenancy()->initialized ? 'tenant' : 'web';
    }

    /**
     * Uma empresa com problema é registrada no log e não impede as outras.
     */
    private function emTodosOsBancos(Closure $acao): void
    {
        tenancy()->central(function () use ($acao): void {
            $acao();

            foreach (Tenant::all() as $tenant) {
                try {
                    $tenant->run(fn () => $acao());
                } catch (Throwable $exception) {
                    report($exception);
                    // O run() não volta ao banco pai quando há exceção.
                    tenancy()->end();
                }
            }
        });
    }
}
