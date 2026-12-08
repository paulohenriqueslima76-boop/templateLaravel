<?php

namespace Tests\Feature;

use App\Enums\Destino;
use App\Filament\Resources\Modulos\Pages\CreateModulo;
use App\Filament\Resources\Modulos\Pages\EditModulo;
use App\Models\Tenant;
use App\Models\User;
use App\Modulos\est\Models\est_model_modulo;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ModuloTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);
        Filament::setCurrentPanel('admin');
    }

    protected function tearDown(): void
    {
        tenancy()->end();
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    public function test_seeder_creates_the_estrutura_module_with_the_modules_screen_in_its_menu(): void
    {
        $this->actingAs($this->superAdmin());

        $this->assertDatabaseHas('est_modulo', ['nome' => 'Estrutura', 'sigla' => 'EST', 'destino' => 'pai', 'padrao' => true]);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('data-group-label="Estrutura"', false)
            ->assertSee('/admin/modulos')
            ->assertDontSee('/admin/modulo/EST');
    }

    public function test_created_module_appears_in_the_menu_with_its_icon_color_and_landing_page(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(CreateModulo::class)
            ->fillForm([
                'nome' => 'Financeiro',
                'sigla' => 'fin',
                'descricao' => 'Contas a pagar e receber.',
                // Fora dos 50 primeiros ícones carregados no campo de busca.
                'icone' => 'heroicon-o-wallet',
                'cor' => '#16a34a',
                'destino' => Destino::Pai,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('est_modulo', ['nome' => 'Financeiro', 'sigla' => 'FIN', 'icone' => 'heroicon-o-wallet', 'padrao' => false]);

        $this->get('/admin/modulo/FIN')
            ->assertOk()
            ->assertSee('data-group-label="Financeiro"', false)
            ->assertSee('--modulo-cor: #16a34a', false)
            ->assertSee('Contas a pagar e receber.');
    }

    public function test_create_rejects_duplicated_and_malformed_values(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(CreateModulo::class)
            ->fillForm(['nome' => 'Estrutura', 'sigla' => 'est', 'icone' => 'heroicon-o-nao-existe', 'cor' => 'red; x'])
            ->call('create')
            ->assertHasFormErrors(['nome' => 'unique', 'sigla' => 'unique', 'icone', 'cor' => 'regex']);
    }

    public function test_client_module_is_hidden_from_the_parent_panel(): void
    {
        est_model_modulo::factory()->paraClientes()->create(['nome' => 'Vendas', 'sigla' => 'VEN']);
        $this->actingAs($this->superAdmin());

        $this->get('/admin')->assertOk()->assertDontSee('data-group-label="Vendas"', false);
        $this->get('/admin/modulo/VEN')->assertNotFound();
    }

    public function test_company_panel_shows_client_modules_read_from_the_parent_database(): void
    {
        est_model_modulo::factory()->paraClientes()->create(['nome' => 'Estoque', 'sigla' => 'ETQ']);
        est_model_modulo::factory()->create(['nome' => 'Somente Pai', 'sigla' => 'PAI']);
        $tenant = Tenant::create(['id' => 'modulo-menu', 'name' => 'Menu']);
        $usuario = $tenant->run(function (): User {
            $this->assertFalse(Schema::hasTable('est_modulo'));

            return User::factory()->create();
        });

        tenancy()->initialize($tenant);

        $this->actingAs($usuario, 'tenant')
            ->get('/app/modulo-menu/modulo/ETQ')
            ->assertOk()
            ->assertSee('data-group-label="Estoque"', false)
            ->assertDontSee('data-group-label="Somente Pai"', false)
            ->assertDontSee('data-group-label="Estrutura"', false);

        $this->get('/app/modulo-menu/modulo/PAI')->assertNotFound();
    }

    public function test_default_module_cannot_be_deleted(): void
    {
        $this->actingAs($this->superAdmin());
        $estrutura = est_model_modulo::where('sigla', est_model_modulo::SIGLA_ESTRUTURA)->sole();

        Livewire::test(EditModulo::class, ['record' => $estrutura->getKey()])
            ->assertActionHidden(DeleteAction::class);

        $this->assertFalse($estrutura->delete());
        $this->assertModelExists($estrutura);
    }

    public function test_modules_screen_returns_403_for_a_user_without_permission(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/modulos')->assertForbidden();
    }

    private function superAdmin(): User
    {
        return User::factory()->create()->assignRole('super_admin');
    }

    public function test_filament_forms_tell_the_window_bar_how_to_save_and_when_they_saved(): void
    {
        $this->actingAs($this->superAdmin());
        $modulo = est_model_modulo::factory()->create();

        $this->get('/admin/modulos')->assertOk()->assertSee('window.janelasConfig', false)->assertSee('id="janelas-modelo-item"', false)->assertDontSee('x-data="janelaDeFormulario', false);
        $this->get('/admin/modulos/create')->assertSee("janelaDeFormulario(\$wire, 'create')", false);
        $this->get("/admin/modulos/{$modulo->id}/edit")->assertSee("janelaDeFormulario(\$wire, 'save')", false);

        Livewire::test(EditModulo::class, ['record' => $modulo->id])
            ->fillForm(['nome' => 'Outro nome'])
            ->call('save')
            ->assertDispatched('janela-salva');
    }

    public function test_each_new_module_gets_its_folders_by_type(): void
    {
        $this->actingAs($this->superAdmin());
        $pasta = config('modulos.pasta').'/log';
        File::deleteDirectory($pasta);

        Livewire::test(CreateModulo::class)
            ->fillForm(['nome' => 'Logística', 'sigla' => 'log', 'icone' => 'heroicon-o-truck', 'cor' => '#000000', 'destino' => 'pai'])
            ->call('create')
            ->assertHasNoFormErrors();

        foreach (['Models', 'Controllers', 'Gerenciamentos', 'Formularios'] as $tipo) {
            $this->assertFileExists("{$pasta}/{$tipo}/.gitkeep");
        }

        File::deleteDirectory($pasta);
    }

    public function test_sigla_that_cannot_be_a_folder_is_refused(): void
    {
        $this->actingAs($this->superAdmin());

        foreach (['base', '1ab', 'a b', '../x'] as $sigla) {
            Livewire::test(CreateModulo::class)
                ->fillForm(['nome' => "Módulo {$sigla}", 'sigla' => $sigla, 'icone' => 'heroicon-o-truck', 'cor' => '#000000', 'destino' => 'pai'])
                ->call('create')
                ->assertHasFormErrors(['sigla']);
        }
    }

    public function test_system_models_keep_their_policies(): void
    {
        foreach (['modulo', 'tabela', 'gerenciamento', 'gerenciamento_icone', 'formulario'] as $nome) {
            $this->assertInstanceOf(
                "App\\Modulos\\est\\Policies\\est_model_{$nome}Policy",
                Gate::getPolicyFor("App\\Modulos\\est\\Models\\est_model_{$nome}"),
            );
        }
    }
}
