<?php

namespace Tests\Feature;

use App\Filament\Pages\PaginaGerenciamento;
use App\Filament\Resources\Formularios\Pages\CreateFormulario;
use App\Filament\Resources\Gerenciamentos\Pages\CreateGerenciamento;
use App\Filament\Resources\Gerenciamentos\Pages\EditGerenciamento;
use App\Filament\Resources\Gerenciamentos\RelationManagers\BotoesRelationManager;
use App\Filament\Resources\Gerenciamentos\RelationManagers\CamposRelationManager;
use App\Filament\Resources\Gerenciamentos\RelationManagers\IconesRelationManager;
use App\Filament\Resources\Icones\Pages\CreateIcone;
use App\Filament\Resources\Tabelas\Pages\EditTabela;
use App\Filament\Resources\Tabelas\RelationManagers\GerenciamentosRelationManager;
use App\Models\User;
use App\Modulos\Base\BaseGerenciamento;
use App\Modulos\Base\ControllerBase;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_gerenciamento_botao;
use App\Modulos\est\Models\est_model_gerenciamento_grupo_botao;
use App\Modulos\est\Models\est_model_gerenciamento_icone;
use App\Modulos\est\Models\est_model_modulo;
use App\Modulos\est\Models\est_model_tabela;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GerenciamentoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('shield:generate', ['--all' => true, '--panel' => 'admin', '--option' => 'permissions']);
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->create()->assignRole('super_admin'));

        ControllerComAcoes::$recebidos = null;
    }

    public function test_screen_is_configured_from_the_table_tab(): void
    {
        $tabela = $this->tabelaDeModulos();

        Livewire::test(GerenciamentosRelationManager::class, ['ownerRecord' => $tabela, 'pageClass' => EditTabela::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['nome' => 'lista', 'titulo' => 'Lista de módulos'])
            ->assertHasNoFormErrors();

        $tela = $tabela->gerenciamentos()->sole();
        [$nome, $sigla] = [$tabela->campos()->where('nome', 'nome')->sole(), $tabela->campos()->where('nome', 'sigla')->sole()];

        Livewire::test(CamposRelationManager::class, ['ownerRecord' => $tela, 'pageClass' => EditGerenciamento::class])
            ->callAction(TestAction::make('adicionar')->table(), ['campos' => [$sigla->id, $nome->id]])
            ->assertHasNoFormErrors();

        $this->assertSame([$sigla->id => 1, $nome->id => 2], $tela->campos()->pluck('ordem', 'campo_id')->all());
        $this->get("/admin/gerenciamentos/{$tela->id}/edit")->assertOk();
    }

    public function test_screen_form_and_icon_can_be_created_from_their_own_screens(): void
    {
        $tabela = $this->tabelaDeModulos();
        $modulo = est_model_modulo::factory()->create();

        Livewire::test(CreateGerenciamento::class)
            ->fillForm(['tabela_id' => $tabela->id, 'nome' => 'avulsa', 'titulo' => 'Avulsa'])
            ->call('create')
            ->assertHasNoFormErrors();
        $tela = $tabela->gerenciamentos()->sole();

        Livewire::test(CreateFormulario::class)
            ->fillForm(['gerenciamento_id' => $tela->id, 'nome' => 'Cadastro', 'nome_fisico' => 'CADASTRO'])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::test(CreateIcone::class)
            ->fillForm(['gerenciamento_id' => $tela->id, 'modulo_id' => $modulo->id, 'nome' => 'Atalho', 'icone' => 'heroicon-o-star', 'cor' => '#ff0000'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(['est_gerenciamento_avulsa', 'est_form_avulsa_cadastro', 'Atalho'], [
            $tela->controller,
            $tela->formularios()->sole()->controller,
            $tela->icones()->sole()->nome,
        ]);
    }

    public function test_new_button_requires_a_selection_and_rejects_a_group_of_another_screen(): void
    {
        $tela = $this->tela();
        $botoes = Livewire::test(BotoesRelationManager::class, ['ownerRecord' => $tela, 'pageClass' => EditGerenciamento::class]);
        $dados = ['nome' => 'aprovar', 'titulo' => 'Aprovar', 'action' => 'aprovar'];

        $botoes->callAction(TestAction::make(CreateAction::class)->table(), [...$dados, 'grupo_botao_id' => est_model_gerenciamento_grupo_botao::factory()->create()->id])
            ->assertHasFormErrors(['grupo_botao_id']);

        $botoes->unmountAction()
            ->callAction(TestAction::make(CreateAction::class)->table(), $dados)
            ->assertHasNoFormErrors();

        $botao = $tela->botoes()->sole();
        $this->assertSame([false, true], [$botao->multiplo, $botao->obrigatorio_selecao]);
    }

    public function test_grid_shows_the_configured_columns_in_order_with_foreign_keys_translated(): void
    {
        $tabelaDeCampos = est_model_tabela::query()->where('model', 'est_model_campo')->sole();
        $tela = est_model_gerenciamento::factory()->for($tabelaDeCampos, 'tabela')->create();
        $tela->campos()->create(['campo_id' => $tabelaDeCampos->campos()->where('nome', 'tabela_id')->sole()->id, 'ordem' => 2]);
        $tela->campos()->create(['campo_id' => $tabelaDeCampos->campos()->where('nome', 'titulo')->sole()->id, 'ordem' => 1]);
        $campo = est_model_campo::query()->orderBy('id')->first();

        $pagina = $this->abrir($tela)
            ->assertCanSeeTableRecords([$campo])
            ->assertTableColumnFormattedStateSet('tabela_id', 'est - modulo', $campo);

        $this->assertSame(['titulo', 'tabela_id'], array_keys($pagina->instance()->getTable()->getColumns()));
        $this->assertTrue($pagina->instance()->getTable()->isSelectionEnabled());
    }

    public function test_icon_puts_the_screen_in_the_menu_and_page_of_the_chosen_module(): void
    {
        $tela = $this->tela();
        $modulo = est_model_modulo::factory()->create(['sigla' => 'TST', 'nome' => 'Testes']);

        $this->get('/admin/modulo/TST')->assertOk()->assertDontSee('Atalho de teste');

        Livewire::test(IconesRelationManager::class, ['ownerRecord' => $tela, 'pageClass' => EditGerenciamento::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['modulo_id' => $modulo->id, 'nome' => 'Atalho de teste', 'icone' => 'heroicon-o-star', 'cor' => '#ff0000'])
            ->assertHasNoFormErrors();

        $this->get('/admin/modulo/TST')
            ->assertOk()
            ->assertSee('data-group-label="Testes"', false)
            ->assertSee('Atalho de teste')
            ->assertSee('color: #ff0000', false)
            ->assertSee("/admin/gerenciamento/{$tela->id}", false);
    }

    public function test_icon_of_a_screen_that_is_not_ready_is_hidden(): void
    {
        $semArquivos = est_model_gerenciamento::factory()->create();
        $icone = est_model_gerenciamento_icone::factory()->for($semArquivos, 'gerenciamento')->create();

        $this->get("/admin/modulo/{$icone->modulo->sigla}")->assertOk()->assertDontSee($icone->nome);
        $this->get("/admin/gerenciamento/{$semArquivos->id}")->assertNotFound();
    }

    public function test_screen_controller_restricts_the_grid_and_overrides_the_table_functions(): void
    {
        $tela = $this->tela(['nome' => 'proprio']);
        class_alias(ControllerDaTela::class, 'App\\Modulos\\tst\\Gerenciamentos\\tst_gerenciamento_proprio');
        $botao = est_model_gerenciamento_botao::factory()->for($tela, 'gerenciamento')->create(['action' => 'aprovar', 'obrigatorio_selecao' => false]);
        $modulo = est_model_modulo::factory()->create();

        $this->abrir($tela)
            ->assertCanSeeTableRecords([$modulo])
            ->assertCanNotSeeTableRecords(est_model_modulo::query()->where('padrao', true)->get())
            ->callAction(TestAction::make("botao_{$botao->id}")->table())
            ->assertNotified('aprovado pela tela');

        $this->assertNull(ControllerComAcoes::$recebidos);
    }

    public function test_screen_returns_403_for_a_user_without_permission(): void
    {
        $tela = $this->tela();
        $this->actingAs(User::factory()->create());

        $this->get("/admin/gerenciamento/{$tela->id}")->assertForbidden();
    }

    public function test_button_runs_the_controller_function_with_the_selected_records(): void
    {
        $tela = $this->tela();
        $botao = est_model_gerenciamento_botao::factory()->for($tela, 'gerenciamento')->create(['action' => 'aprovar', 'multiplo' => true]);
        $modulos = est_model_modulo::factory()->count(2)->create();

        $this->abrir($tela)
            ->selectTableRecords($modulos)
            ->callAction(TestAction::make("botao_{$botao->id}")->table())
            ->assertNotified('2 aprovados');

        $this->assertEqualsCanonicalizing($modulos->modelKeys(), ControllerComAcoes::$recebidos);
    }

    public function test_button_inside_a_group_is_listed_under_the_group_and_still_runs(): void
    {
        $tela = $this->tela();
        $grupo = est_model_gerenciamento_grupo_botao::factory()->for($tela, 'gerenciamento')->create(['nome' => 'Mais opções']);
        $botao = est_model_gerenciamento_botao::factory()->for($tela, 'gerenciamento')
            ->create(['grupo_botao_id' => $grupo->id, 'action' => 'aprovar', 'obrigatorio_selecao' => false]);

        $this->abrir($tela)
            ->assertSee('Mais opções')
            ->callAction(TestAction::make("botao_{$botao->id}")->table())
            ->assertNotified('0 aprovados');
    }

    /**
     * @return array<string, array{array<string, mixed>, int, string}>
     */
    public static function execucoesRecusadas(): array
    {
        return [
            'nothing selected' => [['action' => 'aprovar'], 0, 'Selecione um registro.'],
            'two records on a single button' => [['action' => 'aprovar'], 2, 'Este botão aceita só um registro por vez.'],
            'function that does not receive records' => [['action' => 'excluir'], 1, 'Crie em tst_gerenciamento_acoes a função: public function excluir(Collection $registros)'],
        ];
    }

    /**
     * @param  array<string, mixed>  $configuracao
     */
    #[DataProvider('execucoesRecusadas')]
    public function test_button_is_refused_without_calling_the_controller(array $configuracao, int $selecionados, string $mensagem): void
    {
        $tela = $this->tela(['nome' => 'acoes']);
        $botao = est_model_gerenciamento_botao::factory()->for($tela, 'gerenciamento')->create($configuracao);
        $modulos = est_model_modulo::factory()->count(2)->create();

        $this->abrir($tela)
            ->selectTableRecords($modulos->take($selecionados))
            ->callAction(TestAction::make("botao_{$botao->id}")->table())
            ->assertNotified($mensagem);

        $this->assertNull(ControllerComAcoes::$recebidos);
        $this->assertDatabaseCount('est_modulo', 3);
    }

    public function test_buttons_are_enabled_in_the_browser_according_to_their_parameters(): void
    {
        $tela = $this->tela();
        est_model_gerenciamento_botao::factory()->for($tela, 'gerenciamento')->create();

        $this->abrir($tela)->assertSeeHtml('x-bind:disabled="getSelectedRecordsCount() === 0 || getSelectedRecordsCount() > 1"');

        $tela->botoes()->update(['multiplo' => true, 'obrigatorio_selecao' => false]);

        $this->abrir($tela)->assertDontSeeHtml('x-bind:disabled="getSelectedRecordsCount()');
    }

    /**
     * Tabela cujo model lê est_modulo e cujo controller tem funções para botões.
     *
     * @param  array<string, mixed>  $atributos
     */
    private function tela(array $atributos = []): est_model_gerenciamento
    {
        if (! class_exists('App\\Modulos\\tst\\Models\\tst_model_acoes')) {
            class_alias(est_model_modulo::class, 'App\\Modulos\\tst\\Models\\tst_model_acoes');
            class_alias(ControllerComAcoes::class, 'App\\Modulos\\tst\\Controllers\\tst_controller_acoes');
        }

        $tabela = est_model_tabela::factory()->create(['nome' => 'acoes', 'model' => 'tst_model_acoes', 'controller' => 'tst_controller_acoes']);

        return est_model_gerenciamento::factory()->for($tabela, 'tabela')->create($atributos);
    }

    private function tabelaDeModulos(): est_model_tabela
    {
        return est_model_tabela::query()->where('model', 'est_model_modulo')->sole();
    }

    private function abrir(est_model_gerenciamento $tela): Testable
    {
        return Livewire::test(PaginaGerenciamento::class, ['gerenciamento' => $tela->id]);
    }
}

class ControllerComAcoes extends ControllerBase
{
    /** @var list<int>|null */
    public static ?array $recebidos = null;

    public function model(): string
    {
        return est_model_modulo::class;
    }

    public function aprovar(Collection $registros): string
    {
        self::$recebidos = $registros->modelKeys();

        return "{$registros->count()} aprovados";
    }
}

class ControllerDaTela extends BaseGerenciamento
{
    public function consulta(Builder $consulta): Builder
    {
        return $consulta->where('padrao', false);
    }

    public function aprovar(Collection $registros): string
    {
        return 'aprovado pela tela';
    }
}
