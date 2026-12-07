<?php

namespace Tests\Feature;

use App\Actions\GerarArquivosDaTabela;
use App\Enums\TipoCampo;
use App\Enums\TipoComponente;
use App\Filament\Forms\SelecionarRegistroLigado;
use App\Filament\Pages\PaginaFormulario;
use App\Filament\Pages\PaginaGerenciamento;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Pages\EditGerenciamento;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\BotoesRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\RelationManagers\CamposRelationManager;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\Pages\EditFormulario;
use App\Filament\Resources\Tabelas\Resources\Gerenciamentos\Resources\Formularios\RelationManagers\ComponentesRelationManager;
use App\Http\Controllers\BaseForm;
use App\Http\Controllers\ControllerBase;
use App\Models\est_model_campo;
use App\Models\est_model_formulario;
use App\Models\est_model_formulario_botao;
use App\Models\est_model_formulario_grupo_campo;
use App\Models\est_model_formulario_tab;
use App\Models\est_model_gerenciamento;
use App\Models\est_model_gerenciamento_botao;
use App\Models\est_model_tabela;
use App\Models\frm_model_cidade;
use App\Models\frm_model_uf;
use App\Models\ModelBase;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TableSelect\Livewire\TableSelectLivewireComponent;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Usa tabelas criadas pelo próprio sistema (cadastro, geração e migration),
 * como um usuário do template faria.
 */
class FormularioTest extends TestCase
{
    use RefreshDatabase;

    private est_model_tabela $cidade;

    private est_model_gerenciamento $tela;

    private est_model_formulario $formulario;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->create()->assignRole('super_admin'));

        $this->criarTabelas();
        $this->tela = est_model_gerenciamento::factory()->for($this->cidade, 'tabela')->create();
        $this->formulario = est_model_formulario::factory()->for($this->tela, 'gerenciamento')->create();

        foreach (['NOME' => TipoComponente::Texto, 'POPULACAO' => TipoComponente::Numero, 'CAPITAL' => TipoComponente::SimNao, 'FUNDADA_EM' => TipoComponente::Data, 'UF_ID' => TipoComponente::Fk] as $coluna => $tipo) {
            $this->formulario->componentes()->create(['campo_id' => $this->campo($coluna)->id, 'tipo' => $tipo, 'nome' => "Rótulo {$coluna}"]);
        }
    }

    public function test_form_creates_a_record_and_edits_it(): void
    {
        $uf = $this->uf('Pernambuco');
        $dados = ['NOME' => 'Recife', 'POPULACAO' => 1500000, 'CAPITAL' => true, 'FUNDADA_EM' => '1537-03-12', 'UF_ID' => $uf->id];

        $this->abrirFormulario()
            ->fillForm($dados)
            ->call('salvar')
            ->assertHasNoFormErrors()
            ->assertRedirect();

        $cidade = $this->cidades()->sole();
        $this->assertSame(['Recife', 1500000, true, '1537-03-12', $uf->id], [$cidade->NOME, $cidade->POPULACAO, $cidade->CAPITAL, $cidade->FUNDADA_EM->toDateString(), $cidade->UF_ID]);

        $this->abrirFormulario($cidade->id)
            ->assertSchemaStateSet(['NOME' => 'Recife', 'UF_ID' => $uf->id, 'CAPITAL' => true])
            ->fillForm(['NOME' => 'Olinda', 'POPULACAO' => null])
            ->call('salvar')
            ->assertHasNoFormErrors();

        $cidade = $this->cidades()->sole();
        $this->assertSame(['Olinda', null], [$cidade->NOME, $cidade->POPULACAO]);
    }

    public function test_form_controller_can_change_the_data_before_saving_and_act_after(): void
    {
        class_alias(FormularioComGanchos::class, 'App\\Http\\Controllers\\frm_form_com_ganchos');
        $this->formulario->update(['controller' => 'frm_form_com_ganchos']);

        $this->abrirFormulario()
            ->fillForm(['NOME' => 'recife'])
            ->call('salvar')
            ->assertHasNoFormErrors();

        $cidade = $this->cidades()->sole();
        $this->assertSame('RECIFE', $cidade->NOME);
        $this->assertSame($cidade->id, FormularioComGanchos::$salvo);
    }

    public function test_form_rejects_values_the_columns_do_not_accept(): void
    {
        $this->abrirFormulario()
            ->fillForm(['NOME' => str_repeat('a', 256), 'POPULACAO' => -1, 'UF_ID' => 999])
            ->call('salvar')
            ->assertHasFormErrors(['NOME', 'POPULACAO', 'UF_ID']);

        $this->assertSame(0, $this->cidades()->count());
    }

    public function test_form_shows_tab_pages_and_component_groups(): void
    {
        $this->formulario->update(['nome' => 'Cadastro de cidade']);
        $tab = est_model_formulario_tab::factory()->for($this->formulario, 'formulario')->create(['nome' => 'Dados gerais']);
        $grupo = est_model_formulario_grupo_campo::factory()->for($this->formulario, 'formulario')->create(['nome' => 'Localização', 'tab_id' => $tab->id]);
        $this->formulario->componentes()->where('campo_id', $this->campo('UF_ID')->id)->update(['grupo_campo_id' => $grupo->id]);

        $this->get("/admin/formulario/{$this->formulario->id}")
            ->assertOk()
            ->assertSeeInOrder(['Rótulo NOME', 'Dados gerais', 'Localização', 'Rótulo UF_ID']);
    }

    public function test_form_button_waits_for_a_saved_record_and_receives_it(): void
    {
        $botao = est_model_formulario_botao::factory()->for($this->formulario, 'formulario')->create(['action' => 'marcarComoCapital']);
        $cidade = $this->cidades()->create(['NOME' => 'Recife']);

        $this->abrirFormulario()->assertActionDisabled("botao_{$botao->id}");

        $this->abrirFormulario($cidade->id)
            ->callAction("botao_{$botao->id}")
            ->assertNotified('Recife virou capital')
            ->assertSchemaStateSet(['CAPITAL' => true]);
    }

    public function test_grid_button_opens_the_form_in_a_popup_blank_or_with_the_selected_record(): void
    {
        $dados = ['action' => null, 'formulario_id' => $this->formulario->id];
        $novo = est_model_gerenciamento_botao::factory()->for($this->tela, 'gerenciamento')->create([...$dados, 'obrigatorio_selecao' => false]);
        $editar = est_model_gerenciamento_botao::factory()->for($this->tela, 'gerenciamento')->create($dados);
        $cidade = $this->cidades()->create(['NOME' => 'Recife']);
        $url = fn (array $parametros): string => 'src="'.e(PaginaFormulario::getUrl(['formulario' => $this->formulario->id, ...$parametros])).'"';

        $emBranco = $this->abrirGrid()->selectTableRecords([$cidade])->mountAction(TestAction::make("botao_{$novo->id}")->table());
        $this->assertStringContainsString($url(['popup' => 1]), $emBranco->effects['partials']['action-modals']);

        $doRegistro = $this->abrirGrid()->selectTableRecords([$cidade])->mountAction(TestAction::make("botao_{$editar->id}")->table());
        $this->assertStringContainsString($url(['registro' => $cidade->id, 'popup' => 1]), $doRegistro->effects['partials']['action-modals']);

        $this->abrirGrid()
            ->mountAction(TestAction::make("botao_{$editar->id}")->table())
            ->assertNotified('Selecione um registro.')
            ->assertSet('mountedActions', []);
    }

    public function test_form_in_a_popup_keeps_its_buttons_and_edits_the_record_it_created(): void
    {
        est_model_formulario_botao::factory()->for($this->formulario, 'formulario')->create(['titulo' => 'Botão do topo']);

        $this->get("/admin/formulario/{$this->formulario->id}?popup=1")
            ->assertOk()
            ->assertSee('Botão do topo')
            ->assertDontSee('Voltar');

        $formulario = Livewire::withQueryParams(['popup' => 1])
            ->test(PaginaFormulario::class, ['formulario' => $this->formulario->id])
            ->fillForm(['NOME' => 'Recife'])
            ->call('salvar')
            ->assertNoRedirect()
            ->fillForm(['NOME' => 'Olinda'])
            ->call('salvar')
            ->assertHasNoFormErrors();

        $this->assertSame('Olinda', $this->cidades()->sole()->NOME);
        $formulario->assertSet('registroId', (string) $this->cidades()->sole()->id);
    }

    public function test_popup_screen_has_no_menu_and_shows_only_the_requested_record(): void
    {
        $this->tela->campos()->create(['campo_id' => $this->campo('NOME')->id]);
        $recife = $this->cidades()->create(['NOME' => 'Recife']);
        $olinda = $this->cidades()->create(['NOME' => 'Olinda']);

        $this->get("/admin/gerenciamento/{$this->tela->id}")->assertSee('fi-sidebar-nav', false);
        $this->get("/admin/gerenciamento/{$this->tela->id}?popup=1&registro={$recife->id}")
            ->assertOk()
            ->assertDontSee('fi-sidebar-nav', false)
            ->assertSee('Mostrar todos');

        Livewire::withQueryParams(['popup' => 1, 'registro' => $recife->id])
            ->test(PaginaGerenciamento::class, ['gerenciamento' => $this->tela->id])
            ->assertCanSeeTableRecords([$recife])
            ->assertCanNotSeeTableRecords([$olinda])
            ->call('mostrarTodos')
            ->assertCanSeeTableRecords([$recife, $olinda]);
    }

    public function test_form_of_a_system_table_is_read_only(): void
    {
        $modulos = est_model_tabela::query()->where('model', 'est_model_modulo')->sole();
        $formulario = est_model_formulario::factory()
            ->for(est_model_gerenciamento::factory()->for($modulos, 'tabela'), 'gerenciamento')
            ->create();

        Livewire::test(PaginaFormulario::class, ['formulario' => $formulario->id])
            ->call('salvar')
            ->assertForbidden();

        $this->assertDatabaseCount('est_modulo', 2);
    }

    public function test_grid_searches_and_sorts_only_the_fields_marked_for_it_using_translations(): void
    {
        $this->tela->campos()->create(['campo_id' => $this->campo('NOME')->id, 'ordem' => 1]);
        $this->tela->campos()->create(['campo_id' => $this->campo('UF_ID')->id, 'ordem' => 2, 'pesquisavel' => true, 'ordenavel' => true]);
        $recife = $this->cidades()->create(['NOME' => 'Recife', 'UF_ID' => $this->uf('Pernambuco')->id]);
        $salvador = $this->cidades()->create(['NOME' => 'Salvador', 'UF_ID' => $this->uf('Bahia')->id]);

        $grid = $this->abrirGrid()
            ->searchTable('Pernam')
            ->assertCanSeeTableRecords([$recife])
            ->assertCanNotSeeTableRecords([$salvador])
            ->searchTable('Salvador')
            ->assertCanNotSeeTableRecords([$salvador])
            ->searchTable('')
            ->sortTable('UF_ID')
            ->assertCanSeeTableRecords([$salvador, $recife], inOrder: true);

        $this->assertFalse($grid->instance()->getTable()->getColumn('NOME')->isSortable());
    }

    public function test_grid_filters_by_the_chosen_fields(): void
    {
        foreach (['NOME', 'POPULACAO', 'CAPITAL', 'FUNDADA_EM', 'UF_ID'] as $ordem => $coluna) {
            $this->tela->filtros()->create(['campo_id' => $this->campo($coluna)->id, 'ordem' => $ordem]);
        }
        $recife = $this->cidades()->create(['NOME' => 'Recife', 'POPULACAO' => 1500, 'CAPITAL' => true, 'FUNDADA_EM' => '1537-03-12', 'UF_ID' => $this->uf('Pernambuco')->id]);
        $caruaru = $this->cidades()->create(['NOME' => 'Caruaru', 'POPULACAO' => 300, 'CAPITAL' => false, 'FUNDADA_EM' => '1857-05-18', 'UF_ID' => $this->uf('Bahia')->id]);

        $casos = [
            ['NOME', ['contem' => 'Caru'], $caruaru, $recife],
            ['POPULACAO', ['de' => 1000], $recife, $caruaru],
            ['CAPITAL', false, $caruaru, $recife],
            ['FUNDADA_EM', ['ate' => '1600-01-01'], $recife, $caruaru],
            ['UF_ID', [$recife->UF_ID], $recife, $caruaru],
        ];

        foreach ($casos as [$coluna, $valor, $aparece, $some]) {
            $this->abrirGrid()
                ->filterTable("campo_{$this->campo($coluna)->id}", $valor)
                ->assertCanSeeTableRecords([$aparece])
                ->assertCanNotSeeTableRecords([$some]);
        }
    }

    public function test_adding_grid_fields_sets_the_parameters_that_can_then_be_changed(): void
    {
        $campos = Livewire::test(CamposRelationManager::class, ['ownerRecord' => $this->tela, 'pageClass' => EditGerenciamento::class])
            ->callAction(TestAction::make('adicionar')->table(), ['campos' => [$this->campo('NOME')->id]]);
        $coluna = $this->tela->campos()->sole();

        $this->assertSame([true, true], [$coluna->pesquisavel, $coluna->ordenavel]);

        $campos->callAction(TestAction::make(EditAction::class)->table($coluna), ['pesquisavel' => false])
            ->assertHasNoFormErrors();

        $this->assertFalse($coluna->refresh()->pesquisavel);
    }

    public function test_component_suggests_a_type_and_rejects_an_incompatible_one(): void
    {
        $this->formulario->componentes()->delete();
        $tab = est_model_formulario_tab::factory()->for($this->formulario, 'formulario')->create();
        $grupo = est_model_formulario_grupo_campo::factory()->for($this->formulario, 'formulario')->create();
        $componentes = Livewire::test(ComponentesRelationManager::class, ['ownerRecord' => $this->formulario, 'pageClass' => EditFormulario::class]);

        $componentes->mountAction(TestAction::make(CreateAction::class)->table())
            ->fillForm(['campo_id' => $this->campo('CAPITAL')->id])
            ->assertSchemaStateSet(['tipo' => TipoComponente::SimNao->value, 'nome' => 'CAPITAL'])
            ->fillForm(['tipo' => TipoComponente::Data->value])
            ->callMountedAction()
            ->assertHasFormErrors(['tipo']);

        $componentes->fillForm(['tipo' => TipoComponente::CaixaDeSelecao->value, 'tab_id' => $tab->id, 'grupo_campo_id' => $grupo->id])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $componente = $this->formulario->componentes()->sole();
        $this->assertSame([TipoComponente::CaixaDeSelecao, $grupo->id, null], [$componente->tipo, $componente->grupo_campo_id, $componente->tab_id]);
    }

    public function test_grid_button_that_opens_a_form_drops_the_action_and_multiple_selection(): void
    {
        Livewire::test(BotoesRelationManager::class, ['ownerRecord' => $this->tela, 'pageClass' => EditGerenciamento::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['nome' => 'editar', 'titulo' => 'Editar', 'formulario_id' => $this->formulario->id])
            ->assertHasNoFormErrors();

        $botao = $this->tela->botoes()->sole();
        $this->assertSame([$this->formulario->id, null, false], [$botao->formulario_id, $botao->action, $botao->multiplo]);

        $this->get("/admin/tabelas/{$this->cidade->id}/gerenciamentos/{$this->tela->id}/formularios/{$this->formulario->id}/edit")->assertOk();
    }

    public function test_required_component_blocks_saving_a_blank_value(): void
    {
        $this->parametrizar('NOME', ['obrigatorio' => true]);

        $this->abrirFormulario()
            ->call('salvar')
            ->assertHasFormErrors(['NOME' => 'required']);

        $this->assertSame(0, $this->cidades()->count());
    }

    public function test_read_only_and_invisible_components_never_change_the_stored_value(): void
    {
        $this->parametrizar('NOME', ['somente_leitura' => true]);
        $this->parametrizar('POPULACAO', ['invisivel' => true]);
        $cidade = $this->cidades()->create(['NOME' => 'Recife', 'POPULACAO' => 1500]);

        $this->abrirFormulario($cidade->id)
            ->assertFormFieldIsDisabled('NOME')
            ->assertFormFieldDoesNotExist('POPULACAO')
            ->assertSet('data.POPULACAO', null)
            // Mesmo que o navegador envie outro valor.
            ->set('data.NOME', 'Alterado')
            ->set('data.POPULACAO', 1)
            ->call('salvar')
            ->assertHasNoFormErrors();

        $cidade = $this->cidades()->sole();
        $this->assertSame(['Recife', 1500], [$cidade->NOME, $cidade->POPULACAO]);
    }

    public function test_free_mask_only_accepts_values_in_the_format(): void
    {
        $this->componente('CEP', TipoComponente::Texto, ['mascara' => '#####-AA']);

        $this->abrirFormulario()
            ->fillForm(['CEP' => '5000-PE'])
            ->call('salvar')
            ->assertHasFormErrors(['CEP'])
            ->fillForm(['CEP' => '50000-PE'])
            ->call('salvar')
            ->assertHasNoFormErrors();

        $this->assertSame('50000-PE', $this->cidades()->sole()->CEP);
    }

    public function test_decimal_mask_shows_the_brazilian_format_and_stores_the_number(): void
    {
        $this->componente('ORCAMENTO', TipoComponente::Numero, ['mascara' => '1.234,56']);

        $this->abrirFormulario()
            ->fillForm(['ORCAMENTO' => '12.345,60'])
            ->call('salvar')
            ->assertHasNoFormErrors();

        $cidade = $this->cidades()->sole();
        $this->assertSame('12345.60', $cidade->ORCAMENTO);
        $this->abrirFormulario($cidade->id)->assertSchemaStateSet(['ORCAMENTO' => '12.345,60']);
    }

    public function test_date_mask_sets_the_display_format(): void
    {
        $this->parametrizar('FUNDADA_EM', ['mascara' => 'mm/aaaa']);

        $this->abrirFormulario()->assertFormFieldExists('FUNDADA_EM', fn (DatePicker $campo): bool => $campo->getDisplayFormat() === 'm/Y');
    }

    public function test_password_is_stored_hashed_never_sent_back_and_kept_when_left_blank(): void
    {
        $this->componente('CHAVE', TipoComponente::Senha, ['obrigatorio' => true]);
        $this->tela->campos()->create(['campo_id' => $this->campo('CHAVE')->id, 'pesquisavel' => true]);

        $this->abrirFormulario()->fillForm(['CHAVE' => 'segredo-123'])->call('salvar')->assertHasNoFormErrors();

        $cidade = $this->cidades()->sole();
        $this->assertTrue(Hash::check('segredo-123', $cidade->CHAVE));

        $this->abrirFormulario($cidade->id)
            ->assertSet('data.CHAVE', null)
            ->assertDontSee($cidade->CHAVE)
            ->call('salvar')
            ->assertHasNoFormErrors();

        $this->assertSame($cidade->CHAVE, $this->cidades()->sole()->CHAVE);
        $this->abrirGrid()->assertSee('••••••')->assertDontSee($cidade->CHAVE);
    }

    public function test_empty_foreign_key_offers_the_search_and_fills_with_the_chosen_record(): void
    {
        $uf = $this->uf('Pernambuco', 'PE');

        $formulario = $this->abrirFormulario()
            ->assertActionVisible($this->acaoDaFk('buscar'))
            ->assertActionHidden($this->acaoDaFk('irParaRegistro'))
            ->assertActionHidden($this->acaoDaFk('limpar'))
            ->mountAction($this->acaoDaFk('buscar'));

        // A janela vem num pedaço separado da resposta, já com a lista de registros.
        $janela = $formulario->effects['partials']['action-modals'];
        $this->assertStringContainsString('Selecionar: Rótulo UF_ID', $janela);
        $this->assertStringContainsString('Pernambuco', $janela);

        $formulario->fillForm(['registro' => (string) $uf->id])
            ->callMountedAction()
            ->assertHasNoFormErrors()
            ->assertSchemaStateSet(['UF_ID' => $uf->id])
            ->assertSee('Pernambuco - PE');
    }

    public function test_filled_foreign_key_opens_the_filtered_screen_in_a_popup_and_can_be_cleared(): void
    {
        $uf = $this->uf('Pernambuco', 'PE');
        $cidade = $this->cidades()->create(['UF_ID' => $uf->id]);

        $this->abrirFormulario($cidade->id)
            ->assertActionHidden($this->acaoDaFk('buscar'))
            ->assertActionDisabled($this->acaoDaFk('irParaRegistro'));

        $telaDeUf = est_model_gerenciamento::factory()->for($this->campo('UF_ID')->tabelaLigacao, 'tabela')->create();

        $formulario = $this->abrirFormulario($cidade->id)->mountAction($this->acaoDaFk('irParaRegistro'));
        $url = PaginaGerenciamento::getUrl(['gerenciamento' => $telaDeUf->id, 'registro' => $uf->id, 'popup' => 1]);
        $this->assertStringContainsString('src="'.e($url).'"', $formulario->effects['partials']['action-modals']);

        // O que foi alterado no pop-up aparece quando ele é fechado.
        $uf->update(['NOME' => 'Pernambuco Novo']);
        $formulario->unmountAction()
            ->assertSee('Pernambuco Novo - PE')
            ->callAction($this->acaoDaFk('limpar'))
            ->assertSchemaStateSet(['UF_ID' => null])
            ->assertActionVisible($this->acaoDaFk('buscar'));
    }

    public function test_read_only_foreign_key_can_be_opened_but_not_changed(): void
    {
        $this->parametrizar('UF_ID', ['somente_leitura' => true]);
        $cidade = $this->cidades()->create(['UF_ID' => $this->uf('Pernambuco')->id]);

        $this->abrirFormulario($cidade->id)
            ->assertActionVisible($this->acaoDaFk('irParaRegistro'))
            ->assertActionHidden($this->acaoDaFk('limpar'))
            ->set('data.UF_ID', null)
            ->call('salvar');

        $this->assertSame($cidade->UF_ID, $this->cidades()->sole()->UF_ID);
    }

    public function test_search_list_shows_the_records_of_the_linked_table_by_translation(): void
    {
        $pernambuco = $this->uf('Pernambuco', 'PE');
        $bahia = $this->uf('Bahia', 'BA');

        Livewire::test(TableSelectLivewireComponent::class, [
            'tableConfiguration' => base64_encode(SelecionarRegistroLigado::class),
            'tableArguments' => ['campo' => $this->campo('UF_ID')->id],
        ])
            ->assertTableColumnExists('NOME')
            ->assertTableColumnExists('SIGLA')
            ->searchTable('BA')
            ->assertCanSeeTableRecords([$bahia])
            ->assertCanNotSeeTableRecords([$pernambuco]);
    }

    public function test_component_configuration_validates_the_mask_and_drops_required_when_read_only(): void
    {
        $this->formulario->componentes()->delete();
        $componentes = Livewire::test(ComponentesRelationManager::class, ['ownerRecord' => $this->formulario, 'pageClass' => EditFormulario::class]);

        $componentes->mountAction(TestAction::make(CreateAction::class)->table())
            ->fillForm(['campo_id' => $this->campo('ORCAMENTO')->id])
            ->fillForm(['mascara' => '###', 'obrigatorio' => true, 'somente_leitura' => true])
            ->callMountedAction()
            ->assertHasFormErrors(['mascara']);

        $componentes->fillForm(['mascara' => '1.234,56'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $componente = $this->formulario->componentes()->sole();
        $this->assertSame(['1.234,56', false, true], [$componente->mascara, $componente->obrigatorio, $componente->somente_leitura]);
    }

    private function componente(string $coluna, TipoComponente $tipo, array $parametros = []): void
    {
        $this->formulario->componentes()->create(['campo_id' => $this->campo($coluna)->id, 'tipo' => $tipo, 'nome' => $coluna, ...$parametros]);
    }

    private function parametrizar(string $coluna, array $parametros): void
    {
        $this->formulario->componentes()->where('campo_id', $this->campo($coluna)->id)->sole()->update($parametros);
    }

    private function acaoDaFk(string $nome): TestAction
    {
        return TestAction::make($nome)->schemaComponent('UF_ID', schema: 'form');
    }

    private function criarTabelas(): void
    {
        $uf = est_model_tabela::factory()->create(['sigla' => 'frm', 'nome' => 'uf']);
        est_model_campo::factory()->for($uf, 'tabela')->create(['titulo' => 'NOME', 'nome_fisico' => 'NOME', 'ordem_traducao' => 1]);
        est_model_campo::factory()->for($uf, 'tabela')->create(['titulo' => 'SIGLA', 'nome_fisico' => 'SIGLA', 'ordem_traducao' => 2]);

        $this->cidade = est_model_tabela::factory()->create(['sigla' => 'frm', 'nome' => 'cidade']);

        foreach (['NOME' => TipoCampo::String, 'POPULACAO' => TipoCampo::UnsignedInteger, 'CAPITAL' => TipoCampo::Boolean, 'FUNDADA_EM' => TipoCampo::Date, 'UF_ID' => TipoCampo::UnsignedBigInteger, 'CEP' => TipoCampo::String, 'ORCAMENTO' => TipoCampo::Decimal, 'CHAVE' => TipoCampo::String] as $coluna => $tipo) {
            est_model_campo::factory()->for($this->cidade, 'tabela')->create([
                'titulo' => $coluna,
                'nome_fisico' => $coluna,
                'tipo' => $tipo,
                'tabela_ligacao_id' => $coluna === 'UF_ID' ? $uf->id : null,
            ]);
        }

        $pasta = storage_path('framework/testing/formulario');
        File::deleteDirectory($pasta);
        $this->app->useAppPath("{$pasta}/app");
        $this->app->useDatabasePath("{$pasta}/database");

        app(GerarArquivosDaTabela::class)->handle($uf);
        app(GerarArquivosDaTabela::class)->handle($this->cidade);

        foreach (File::glob("{$pasta}/database/migrations/*.php") as $migration) {
            (require $migration)->up();
        }

        // Classes só podem ser declaradas uma vez por processo.
        if (! class_exists('App\\Models\\frm_model_cidade', false)) {
            require "{$pasta}/app/Models/frm_model_uf.php";
            require "{$pasta}/app/Models/frm_model_cidade.php";
            class_alias(ControllerDeCidade::class, 'App\\Http\\Controllers\\frm_controller_cidade');
        }

        $this->app->useAppPath(base_path('app'));
        $this->app->useDatabasePath(base_path('database'));
        File::deleteDirectory($pasta);
    }

    private function campo(string $coluna): est_model_campo
    {
        return $this->cidade->campos()->where('nome_fisico', $coluna)->sole();
    }

    private function cidades(): mixed
    {
        return frm_model_cidade::query();
    }

    private function uf(string $nome, ?string $sigla = null): mixed
    {
        return frm_model_uf::query()->create(['NOME' => $nome, 'SIGLA' => $sigla]);
    }

    private function abrirFormulario(?int $registro = null): Testable
    {
        return Livewire::test(PaginaFormulario::class, ['formulario' => $this->formulario->id, 'registro' => $registro === null ? null : (string) $registro]);
    }

    private function abrirGrid(): Testable
    {
        return Livewire::test(PaginaGerenciamento::class, ['gerenciamento' => $this->tela->id]);
    }
}

class ControllerDeCidade extends ControllerBase
{
    public function model(): string
    {
        return 'App\\Models\\frm_model_cidade';
    }

    public function marcarComoCapital(Collection $registros): string
    {
        $registros->each->update(['CAPITAL' => true]);

        return "{$registros->first()->NOME} virou capital";
    }
}

class FormularioComGanchos extends BaseForm
{
    public static ?int $salvo = null;

    public function antesDeSalvar(array $dados, ?ModelBase $registro): array
    {
        return [...$dados, 'NOME' => mb_strtoupper($dados['NOME'])];
    }

    public function depoisDeSalvar(ModelBase $registro): void
    {
        self::$salvo = $registro->id;
    }
}
