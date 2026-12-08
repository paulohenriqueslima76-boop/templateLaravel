<?php

namespace Tests\Feature;

use App\Enums\Destino;
use App\Enums\TipoCampo;
use App\Enums\TipoTabela;
use App\Filament\Resources\Tabelas\Pages\CreateTabela;
use App\Filament\Resources\Tabelas\Pages\EditTabela;
use App\Filament\Resources\Tabelas\RelationManagers\CamposRelationManager;
use App\Filament\Resources\Tabelas\RelationManagers\TraducaoRelationManager;
use App\Models\User;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_modulo;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TabelaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);
        Filament::setCurrentPanel('admin');
    }

    public function test_system_tables_are_registered_with_their_files_and_every_column(): void
    {
        $tabelas = est_model_tabela::with('campos')->orderBy('id')->get();

        $this->assertSame([
            'est_modulo', 'est_tabela', 'est_campo',
            'est_gerenciamento', 'est_gerenciamento_icone', 'est_gerenciamento_campo', 'est_gerenciamento_filtro', 'est_gerenciamento_grupo_botao', 'est_gerenciamento_botao',
            'est_formulario', 'est_formulario_tab', 'est_formulario_grupo_campo', 'est_formulario_campo', 'est_formulario_grupo_botao', 'est_formulario_botao',
        ], $tabelas->map->nomeFisico()->all());

        foreach ($tabelas as $tabela) {
            $this->assertTrue(class_exists($tabela->classeDoModel()));
            $this->assertTrue(class_exists($tabela->classeDoController()));
            $this->assertEqualsCanonicalizing(
                array_values(array_diff(Schema::getColumnListing($tabela->nomeFisico()), ['id', 'created_at', 'updated_at'])),
                $tabela->campos->pluck('nome')->all(),
            );
        }
    }

    public function test_edit_and_create_pages_keep_their_tabs_in_one_card_starting_with_geral(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('super_admin'));
        $tabela = est_model_tabela::query()->orderBy('id')->first();

        $this->get("/admin/tabelas/{$tabela->id}/edit")
            ->assertOk()
            ->assertSee('fi-sc-tabs fi-contained', false)
            ->assertSeeInOrder(['Geral', 'Campos', 'Tradução', 'Gerenciamento']);

        $this->get('/admin/tabelas/create')
            ->assertOk()
            ->assertSee('fi-sc-tabs fi-contained', false)
            ->assertSee('Geral');
    }

    public function test_menu_shows_the_tables_screen_inside_estrutura(): void
    {
        $this->actingAs($this->superAdmin());

        $this->get('/admin/tabelas')->assertOk()->assertSee('data-group-label="Estrutura"', false);
    }

    public function test_sigla_and_name_fill_the_file_names_and_the_destination_of_the_module(): void
    {
        $this->actingAs($this->superAdmin());
        est_model_modulo::factory()->paraClientes()->create(['sigla' => 'TS']);

        Livewire::test(CreateTabela::class)
            ->set('data.sigla', 'ts')
            ->set('data.nome', 'Cliente')
            ->assertSchemaStateSet([
                'model' => 'ts_model_cliente',
                'controller' => 'ts_controller_cliente',
                'destino' => Destino::Clientes,
            ])
            ->set('data.tipo', TipoTabela::Ligacao->value)
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('est_tabela', ['sigla' => 'ts', 'nome' => 'cliente', 'tipo' => 'ligacao', 'destino' => 'clientes']);
    }

    public function test_create_rejects_a_repeated_table_and_file_names_that_are_not_safe(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(CreateTabela::class)
            ->fillForm(['sigla' => 'est', 'nome' => 'modulo', 'model' => '../User', 'controller' => 'est_controller_modulo'])
            ->call('create')
            ->assertHasFormErrors(['nome' => 'unique', 'model' => 'regex', 'controller' => 'unique']);
    }

    public function test_field_is_saved_with_an_uppercase_physical_name(): void
    {
        $this->actingAs($this->superAdmin());
        $tabela = est_model_tabela::factory()->create();

        $this->camposDe($tabela)
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'titulo' => 'Nome do cliente',
                'nome' => 'nome',
                'nome_fisico' => 'nome_cliente',
                'tipo' => TipoCampo::String->value,
                'texto_ajuda' => 'Nome completo.',
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('est_campo', ['tabela_id' => $tabela->id, 'nome_fisico' => 'NOME_CLIENTE', 'texto_ajuda' => 'Nome completo.']);
    }

    public function test_field_rejects_automatic_and_repeated_column_names(): void
    {
        $this->actingAs($this->superAdmin());
        $tabela = est_model_tabela::factory()->create();
        est_model_campo::factory()->for($tabela, 'tabela')->create(['nome_fisico' => 'CIDADE']);

        foreach (['id' => 'not_in', 'cidade' => 'unique'] as $nomeFisico => $regra) {
            $this->camposDe($tabela)
                ->callAction(TestAction::make(CreateAction::class)->table(), ['titulo' => 'X', 'nome' => 'x', 'nome_fisico' => $nomeFisico])
                ->assertHasFormErrors(['nome_fisico' => $regra]);
        }
    }

    public function test_foreign_key_links_by_the_id_unless_another_field_is_chosen(): void
    {
        $this->actingAs($this->superAdmin());
        $estado = est_model_tabela::factory()->create();
        $uf = est_model_campo::factory()->for($estado, 'tabela')->create(['nome_fisico' => 'UF', 'tipo' => TipoCampo::Char]);
        $cidade = est_model_tabela::factory()->create();
        $campos = $this->camposDe($cidade);

        $campos->callAction(TestAction::make(CreateAction::class)->table(), [
            'titulo' => 'Estado', 'nome' => 'estado', 'nome_fisico' => 'ESTADO_ID',
            'chave_estrangeira' => true, 'tabela_ligacao_id' => $estado->id,
        ])->assertHasNoFormErrors();

        $campo = $cidade->campos()->sole();
        $this->assertSame([$estado->id, null, TipoCampo::UnsignedBigInteger], [$campo->tabela_ligacao_id, $campo->campo_ligacao_id, $campo->tipo]);

        $campos->callAction(TestAction::make(EditAction::class)->table($campo), ['campo_ligacao_id' => $uf->id])
            ->assertHasNoFormErrors();

        $campo->refresh();
        $this->assertSame([$estado->id, $uf->id, TipoCampo::Char], [$campo->tabela_ligacao_id, $campo->campo_ligacao_id, $campo->tipo]);

        $campos->callAction(TestAction::make(EditAction::class)->table($campo), ['chave_estrangeira' => false])
            ->assertHasNoFormErrors();

        $campo->refresh();
        $this->assertSame([null, null], [$campo->tabela_ligacao_id, $campo->campo_ligacao_id]);
    }

    public function test_foreign_key_rejects_a_link_field_from_another_table(): void
    {
        $this->actingAs($this->superAdmin());
        $estado = est_model_tabela::factory()->create();
        $deOutraTabela = est_model_campo::factory()->create();

        $this->camposDe(est_model_tabela::factory()->create())
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'titulo' => 'Estado', 'nome' => 'estado', 'nome_fisico' => 'ESTADO',
                'chave_estrangeira' => true, 'tabela_ligacao_id' => $estado->id, 'campo_ligacao_id' => $deOutraTabela->id,
            ])
            ->assertHasFormErrors(['campo_ligacao_id']);
    }

    public function test_field_used_as_a_link_cannot_be_deleted(): void
    {
        $ligado = est_model_campo::factory()->create();
        $chave = est_model_campo::factory()->create(['tabela_ligacao_id' => $ligado->tabela_id, 'campo_ligacao_id' => $ligado->id]);

        $this->assertFalse($ligado->delete());

        $chave->delete();
        $this->assertTrue($ligado->delete());
    }

    public function test_translation_keeps_the_chosen_fields_in_order(): void
    {
        $this->actingAs($this->superAdmin());
        $tabela = est_model_tabela::factory()->create();
        [$codigo, $nome] = est_model_campo::factory()->count(2)->for($tabela, 'tabela')->create();

        $traducao = Livewire::test(TraducaoRelationManager::class, ['ownerRecord' => $tabela, 'pageClass' => EditTabela::class])
            ->callAction(TestAction::make('adicionar')->table(), ['campos' => [$nome->id, $codigo->id]])
            ->assertHasNoFormErrors();

        $this->assertSame([$nome->id, $codigo->id], $tabela->camposDeTraducao()->pluck('id')->all());

        $traducao->callAction(TestAction::make('remover')->table($nome));

        $this->assertSame([$codigo->id], $tabela->camposDeTraducao()->pluck('id')->all());
    }

    public function test_table_referenced_by_a_foreign_key_cannot_be_deleted(): void
    {
        $referenciada = est_model_tabela::factory()->create();
        $campo = est_model_campo::factory()->create(['tabela_ligacao_id' => $referenciada->id]);

        $this->assertFalse($referenciada->delete());

        $this->assertTrue($campo->tabela->delete());
        $this->assertTrue($referenciada->delete());
        $this->assertDatabaseMissing('est_campo', ['id' => $campo->id]);
    }

    public function test_tables_screen_returns_403_for_a_user_without_permission(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/tabelas')->assertForbidden();
    }

    private function camposDe(est_model_tabela $tabela): Testable
    {
        return Livewire::test(CamposRelationManager::class, ['ownerRecord' => $tabela, 'pageClass' => EditTabela::class]);
    }

    private function superAdmin(): User
    {
        return User::factory()->create()->assignRole('super_admin');
    }
}
