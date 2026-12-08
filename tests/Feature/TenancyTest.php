<?php

namespace Tests\Feature;

use App\Enums\Destino;
use App\Filament\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Resources\Tenants\Pages\EditTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Modulos\Base\ModelBase;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Permissões do painel central + papel super_admin (Shield).
        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->create()->assignRole('super_admin'));
    }

    protected function tearDown(): void
    {
        // Garante que bancos de empresa criados pelos testes não fiquem no disco.
        tenancy()->end();
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    public function test_cadastrar_empresa_cria_banco_proprio_com_o_administrador(): void
    {
        Livewire::test(CreateTenant::class)
            ->fillForm([
                'name' => 'Empresa Teste',
                'id' => 'empresa-teste',
                'admin_name' => 'Maria',
                'admin_email' => 'maria@teste.com',
                'admin_password' => 'senha-segura',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $tenant = Tenant::find('empresa-teste');

        $this->assertNotNull($tenant);
        $this->assertSame('Empresa Teste', $tenant->name);
        $this->assertFileExists(database_path('tenantempresa-teste.sqlite'));

        // O administrador existe só no banco da empresa, não no central.
        $this->assertDatabaseMissing('users', ['email' => 'maria@teste.com']);
        // ...com o papel super_admin do guard `tenant`, criado no banco da empresa.
        $tenant->run(function (): void {
            $maria = User::where('email', 'maria@teste.com')->first();

            $this->assertNotNull($maria);
            $this->assertTrue($maria->hasRole('super_admin', 'tenant'));
            $this->assertTrue($maria->roles->first()->permissions->contains('name', 'ViewAny:User'));
        });

        // Os campos do administrador não vazam para a coluna JSON `data`.
        $this->assertNull($tenant->admin_password);
    }

    public function test_tela_de_gerenciamento_da_empresa_le_o_banco_dela(): void
    {
        // Uma "tabela das empresas" que, no teste, é a de usuários de cada banco.
        if (! class_exists('App\\Modulos\\tst\\Models\\tst_model_pessoa')) {
            class_alias(Pessoa::class, 'App\\Modulos\\tst\\Models\\tst_model_pessoa');
        }
        $tabela = est_model_tabela::factory()->create(['nome' => 'pessoa', 'model' => 'tst_model_pessoa', 'destino' => Destino::Clientes]);
        $tela = est_model_gerenciamento::factory()->for($tabela, 'tabela')->create(['titulo' => 'Pessoas']);
        $tela->campos()->create(['campo_id' => est_model_campo::factory()->for($tabela, 'tabela')->create(['nome_fisico' => 'EMAIL'])->id]);

        $this->get("/admin/gerenciamento/{$tela->id}")->assertNotFound();

        $tenant = Tenant::create(['id' => 'com-tela', 'name' => 'Com Tela']);
        $admin = $tenant->run(fn (): User => User::factory()->create(['email' => 'so-na-empresa@teste.com'])->assignRole(Role::findByName('super_admin', 'tenant')));

        $this->actingAs($admin, 'tenant')
            ->get("/app/com-tela/gerenciamento/{$tela->id}")
            ->assertOk()
            ->assertSee('Pessoas')
            ->assertSee('so-na-empresa@teste.com');

        // O formulário busca o registro no banco da empresa: o central não tem o segundo usuário.
        $formulario = est_model_formulario::factory()->for($tela, 'gerenciamento')->create(['nome' => 'Ficha da pessoa']);
        $segundo = $tenant->run(fn (): User => User::factory()->create());

        $this->get("/app/com-tela/formulario/{$formulario->id}/{$segundo->id}")->assertOk()->assertSee('Ficha da pessoa');
        $this->get("/app/com-tela/formulario/{$formulario->id}/999")->assertNotFound();
    }

    public function test_identificador_precisa_ser_um_slug_valido_e_unico(): void
    {
        Tenant::create(['id' => 'existente', 'name' => 'Existente']);

        $dados = ['name' => 'X', 'admin_name' => 'A', 'admin_email' => 'a@a.com', 'admin_password' => 'senha-segura'];

        Livewire::test(CreateTenant::class)
            ->fillForm([...$dados, 'id' => 'Com Espaço'])
            ->call('create')
            ->assertHasFormErrors(['id' => 'regex']);

        Livewire::test(CreateTenant::class)
            ->fillForm([...$dados, 'id' => 'existente'])
            ->call('create')
            ->assertHasFormErrors(['id' => 'unique']);
    }

    public function test_excluir_empresa_apaga_o_banco_dela(): void
    {
        $tenant = Tenant::create(['id' => 'para-excluir', 'name' => 'Para Excluir']);
        $this->assertFileExists(database_path('tenantpara-excluir.sqlite'));

        Livewire::test(EditTenant::class, ['record' => $tenant->getKey()])
            ->callAction(DeleteAction::class);

        $this->assertNull(Tenant::find('para-excluir'));
        $this->assertFileDoesNotExist(database_path('tenantpara-excluir.sqlite'));
    }

    public function test_admin_central_sem_papel_nao_acessa_empresas(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/tenants')->assertForbidden();
    }

    public function test_empresa_inexistente_retorna_404(): void
    {
        $this->get('/app/nao-existe/login')->assertNotFound();
    }
}

class Pessoa extends ModelBase
{
    protected $table = 'users';

    public function getAttribute($key): mixed
    {
        // Os campos gerados são em caixa alta; a tabela de usuários usa minúsculas.
        return parent::getAttribute(strtolower($key));
    }
}
