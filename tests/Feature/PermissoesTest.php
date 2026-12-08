<?php

namespace Tests\Feature;

use App\Enums\Destino;
use App\Filament\Pages\PaginaFormulario;
use App\Filament\Pages\PaginaGerenciamento;
use App\Models\Tenant;
use App\Models\User;
use App\Modulos\Base\ModelBase;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_gerenciamento_icone;
use App\Modulos\est\Models\est_model_tabela;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Once;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermissoesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);
        Filament::setCurrentPanel('admin');
        $this->admin = User::factory()->create()->assignRole('super_admin');
        $this->actingAs($this->admin);
    }

    protected function tearDown(): void
    {
        tenancy()->end();
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    public function test_new_table_and_form_get_permissions_in_the_databases_of_the_destination(): void
    {
        $antiga = Tenant::create(['id' => 'antiga', 'name' => 'Antiga']);
        $pai = $this->formulario(Destino::Pai, 'so_pai');
        $clientes = $this->formulario(Destino::Clientes, 'so_clientes');
        $nova = Tenant::create(['id' => 'nova', 'name' => 'Nova']);

        $doPai = $this->nomes($pai);
        $dosClientes = $this->nomes($clientes);

        $this->assertEqualsCanonicalizing($doPai, $this->doSuperAdmin([...$doPai, ...$dosClientes]));

        foreach ([$antiga, $nova] as $empresa) {
            $empresa->run(fn () => $this->assertEqualsCanonicalizing($dosClientes, $this->doSuperAdmin([...$doPai, ...$dosClientes])));
        }

        // A tela de papéis do Shield lista as mesmas, para marcar em outros papéis.
        Once::flush();
        $this->assertEqualsCanonicalizing($doPai, array_keys(FilamentShield::getCustomPermissions()));
    }

    public function test_permissions_follow_destination_rename_and_deletion(): void
    {
        $empresa = Tenant::create(['id' => 'segue', 'name' => 'Segue']);
        $formulario = $this->formulario(Destino::Clientes, 'item');
        $tabela = $formulario->gerenciamento->tabela;
        $empresa->run(fn () => Role::create(['name' => 'operador', 'guard_name' => 'tenant'])->givePermissionTo('Create:TstModelItem'));

        $tabela->update(['model' => 'tst_model_produto']);
        $empresa->run(fn () => $this->assertTrue(Role::findByName('operador', 'tenant')->hasPermissionTo('Create:TstModelProduto')));

        $tabela->update(['destino' => Destino::Pai]);
        $nomes = ['Create:TstModelProduto', "View:Formulario{$formulario->id}"];
        $empresa->run(fn () => $this->assertSame([], $this->existentes($nomes)));
        $this->assertEqualsCanonicalizing($nomes, $this->existentes($nomes));

        $tabela->delete();
        $this->assertSame([], $this->existentes($nomes));
    }

    public function test_screens_require_the_permissions_of_the_table_and_of_the_form(): void
    {
        $formulario = $this->formulario(Destino::Pai, 'membro');
        $tela = $formulario->gerenciamento;
        est_model_gerenciamento_icone::factory()->for($tela, 'gerenciamento')->create();
        $registro = $this->admin->id;

        $papel = Role::create(['name' => 'operador', 'guard_name' => 'web']);
        $papel->givePermissionTo('View:PaginaGerenciamento', 'View:PaginaFormulario');
        $this->actingAs(User::factory()->create()->assignRole($papel));

        $this->get("/admin/gerenciamento/{$tela->id}")->assertForbidden();
        $this->assertCount(0, PaginaGerenciamento::iconesDoMenu()->where('gerenciamento_id', $tela->id));

        $papel->givePermissionTo('ViewAny:TstModelMembro');
        $this->get("/admin/gerenciamento/{$tela->id}")->assertOk();
        $this->assertCount(1, PaginaGerenciamento::iconesDoMenu()->where('gerenciamento_id', $tela->id));
        $this->get("/admin/formulario/{$formulario->id}/{$registro}")->assertForbidden();

        $papel->givePermissionTo("View:Formulario{$formulario->id}");
        $this->get("/admin/formulario/{$formulario->id}")->assertForbidden();
        Livewire::test(PaginaFormulario::class, ['formulario' => $formulario->id, 'registro' => (string) $registro])
            ->assertOk()
            ->call('salvar')
            ->assertForbidden();

        $papel->givePermissionTo('Create:TstModelMembro');
        $this->get("/admin/formulario/{$formulario->id}")->assertOk();
    }

    public function test_command_restores_missing_permissions_everywhere(): void
    {
        $empresa = Tenant::create(['id' => 'repara', 'name' => 'Repara']);
        $nomes = $this->nomes($this->formulario(Destino::Ambos, 'nota'));
        Permission::query()->whereIn('name', $nomes)->get()->each->delete();
        $empresa->run(fn () => Permission::query()->whereIn('name', $nomes)->get()->each->delete());

        $this->artisan('permissoes:sincronizar')->assertSuccessful();

        $this->assertEqualsCanonicalizing($nomes, $this->existentes($nomes));
        $empresa->run(fn () => $this->assertEqualsCanonicalizing($nomes, $this->existentes($nomes)));
    }

    /**
     * Cadastra uma tabela, sua tela e um formulário. O model aponta para a
     * tabela de usuários, que existe em todos os bancos.
     */
    private function formulario(Destino $destino, string $nome): est_model_formulario
    {
        $classe = "App\\Modulos\\tst\\Models\\tst_model_{$nome}";

        if (! class_exists($classe)) {
            class_alias(RegistroDeTeste::class, $classe);
        }

        $tabela = est_model_tabela::factory()->create(['nome' => $nome, 'destino' => $destino]);

        return est_model_formulario::factory()
            ->for(est_model_gerenciamento::factory()->for($tabela, 'tabela'), 'gerenciamento')
            ->create();
    }

    /**
     * @return list<string>
     */
    private function nomes(est_model_formulario $formulario): array
    {
        $assunto = str($formulario->gerenciamento->tabela->model)->studly();

        return ["ViewAny:{$assunto}", "Create:{$assunto}", "Update:{$assunto}", "Delete:{$assunto}", "View:Formulario{$formulario->id}"];
    }

    /**
     * @param  list<string>  $nomes
     * @return list<string>
     */
    private function existentes(array $nomes): array
    {
        return Permission::query()->whereIn('name', $nomes)->pluck('name')->all();
    }

    /**
     * @param  list<string>  $nomes
     * @return list<string>
     */
    private function doSuperAdmin(array $nomes): array
    {
        $guard = tenancy()->initialized ? 'tenant' : 'web';

        return Role::findByName('super_admin', $guard)->permissions()->whereIn('name', $nomes)->pluck('name')->all();
    }
}

class RegistroDeTeste extends ModelBase
{
    protected $table = 'users';
}
