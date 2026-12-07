<?php

namespace Tests\Feature;

use App\Filament\Pages\PaginaFormulario;
use App\Filament\Pages\PaginaGerenciamento;
use App\Models\est_model_gerenciamento;
use App\Models\est_model_tabela;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.email' => 'dono@template.test', 'admin.password' => null]);
    }

    public function test_seeded_admin_can_use_the_central_panel(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'dono@template.test')->sole();

        $this->actingAs($admin)->get('/admin/tabelas')->assertOk();
        $this->assertTrue(Hash::check('password', $admin->password));
    }

    public function test_seeding_again_keeps_the_existing_admin_and_password(): void
    {
        $this->seed();
        User::query()->sole()->update(['password' => 'trocada-depois']);

        $this->seed();

        $this->assertTrue(Hash::check('trocada-depois', User::query()->sole()->password));
    }

    public function test_fresh_install_has_every_system_screen_working_inside_operacional(): void
    {
        $this->seed();
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::query()->sole());

        $telas = est_model_gerenciamento::query()->with(['tabela', 'formularios', 'icones.modulo'])->get();
        $this->assertCount(est_model_tabela::query()->count(), $telas);

        $pagina = $this->get('/admin/modulo/OPE')->assertOk();

        foreach ($telas as $tela) {
            $formulario = $tela->formularios->sole();
            $icone = $tela->icones->sole();
            $registro = $tela->tabela->classeDoModel()::query()->first();

            $this->assertSame('OPE', $icone->modulo->sigla);
            $this->assertNotNull($tela->controlador(), $tela->controller);
            $this->assertNotNull($formulario->controlador(), $formulario->controller);
            $pagina->assertSee($icone->nome);

            Livewire::test(PaginaGerenciamento::class, ['gerenciamento' => $tela->id])->assertOk();
            Livewire::test(PaginaFormulario::class, ['formulario' => $formulario->id, 'registro' => $registro?->getKey()])->assertOk();
        }
    }

    public function test_seeding_again_does_not_duplicate_the_structure(): void
    {
        $tabelas = ['est_modulo', 'est_tabela', 'est_campo', 'est_gerenciamento', 'est_gerenciamento_campo', 'est_formulario', 'est_formulario_campo', 'est_gerenciamento_icone'];
        $contar = fn (): array => array_map(fn (string $tabela): int => DB::table($tabela)->count(), $tabelas);

        $this->seed();
        $antes = $contar();
        $this->seed();

        $this->assertSame($antes, $contar());
    }

    public function test_production_requires_a_configured_password(): void
    {
        $this->app['env'] = 'production';

        $this->assertThrows(fn () => app(DatabaseSeeder::class)->run(), RuntimeException::class, 'ADMIN_PASSWORD');
        $this->assertDatabaseEmpty('users');
    }
}
