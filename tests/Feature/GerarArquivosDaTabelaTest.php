<?php

namespace Tests\Feature;

use App\Actions\GerarArquivosDaTabela;
use App\Actions\GerarControllerDaTela;
use App\Enums\Destino;
use App\Enums\TipoCampo;
use App\Exceptions\GeracaoDeArquivosException;
use App\Models\User;
use App\Modulos\Base\PastaDoModulo;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_tabela;
use App\Modulos\lg\Models\lg_model_cidade;
use App\Modulos\lg\Models\lg_model_uf;
use App\Modulos\ts\Controllers\ts_controller_cliente;
use App\Modulos\ts\Models\ts_model_cidade;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class GerarArquivosDaTabelaTest extends TestCase
{
    use RefreshDatabase;

    private string $pasta;

    protected function setUp(): void
    {
        parent::setUp();

        // Os arquivos são gerados numa pasta temporária, nunca no projeto.
        $this->pasta = storage_path('framework/testing/gerador-'.uniqid());
        $this->app->useAppPath("{$this->pasta}/app");
        config(['modulos.pasta' => "{$this->pasta}/app/Modulos"]);
        $this->app->useDatabasePath("{$this->pasta}/database");
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->pasta);

        parent::tearDown();
    }

    public function test_generated_files_create_the_table_and_work_together(): void
    {
        $cidade = est_model_tabela::factory()->create(['sigla' => 'ts', 'nome' => 'cidade']);
        est_model_campo::factory()->for($cidade, 'tabela')->create(['nome_fisico' => 'NOME', 'ordem_traducao' => 1]);
        $cliente = est_model_tabela::factory()->create(['sigla' => 'ts', 'nome' => 'cliente']);
        est_model_campo::factory()->for($cliente, 'tabela')->create(['nome_fisico' => 'NOME', 'ordem_traducao' => 1]);
        est_model_campo::factory()->for($cliente, 'tabela')->create(['nome_fisico' => 'ATIVO', 'tipo' => TipoCampo::Boolean]);
        est_model_campo::factory()->for($cliente, 'tabela')->create(['nome_fisico' => 'CIDADE_ID', 'tabela_ligacao_id' => $cidade->id]);

        app(GerarArquivosDaTabela::class)->handle($cidade);
        $resultado = app(GerarArquivosDaTabela::class)->handle($cliente);

        $this->assertCount(4, $resultado['criados']);

        foreach (File::glob(database_path('migrations/*.php')) as $migration) {
            (require $migration)->up();
        }

        foreach (['Models/ts_model_cidade', 'Models/ts_model_cliente', 'Controllers/ts_controller_cliente'] as $arquivo) {
            require config('modulos.pasta')."/ts/{$arquivo}.php";
        }

        $cidadeSalva = ts_model_cidade::create(['NOME' => 'Recife']);
        $salvo = (new ts_controller_cliente)->criar(['NOME' => 'Maria', 'ATIVO' => 1, 'CIDADE_ID' => $cidadeSalva->id]);

        $this->assertDatabaseHas('ts_cliente', ['NOME' => 'Maria', 'CIDADE_ID' => $cidadeSalva->id]);
        $this->assertTrue($salvo->refresh()->ATIVO);
        $this->assertSame('Maria', $salvo->traducao());
        $this->assertSame('Recife', $salvo->cidade->traducao());

        // A policy gerada responde pelas permissões da tabela.
        require config('modulos.pasta').'/ts/Policies/ts_model_clientePolicy.php';
        $usuario = User::factory()->create();
        $this->assertFalse($usuario->can('update', $salvo));

        $usuario->givePermissionTo(Permission::findByName('Update:TsModelCliente', 'web'));
        $this->assertTrue($usuario->can('update', $salvo));
    }

    public function test_foreign_key_to_another_field_makes_it_unique_and_is_enforced(): void
    {
        $uf = est_model_tabela::factory()->create(['sigla' => 'lg', 'nome' => 'uf']);
        $sigla = est_model_campo::factory()->for($uf, 'tabela')->create(['nome_fisico' => 'SIGLA', 'tipo' => TipoCampo::Char, 'ordem_traducao' => 1]);
        $ligacao = ['nome_fisico' => 'UF', 'tabela_ligacao_id' => $uf->id, 'campo_ligacao_id' => $sigla->id];
        $cidade = est_model_tabela::factory()->create(['sigla' => 'lg', 'nome' => 'cidade']);
        est_model_campo::factory()->for($cidade, 'tabela')->create($ligacao);
        $porto = est_model_tabela::factory()->create(['sigla' => 'lg', 'nome' => 'porto']);
        est_model_campo::factory()->for($porto, 'tabela')->create($ligacao);

        foreach ([$uf, $cidade, $porto] as $tabela) {
            app(GerarArquivosDaTabela::class)->handle($tabela);
        }

        // Duas tabelas ligadas ao mesmo campo: o índice único é criado só uma vez.
        foreach (File::glob(database_path('migrations/*.php')) as $migration) {
            (require $migration)->up();
        }
        require PastaDoModulo::arquivo('lg', 'Models', 'lg_model_uf');
        require PastaDoModulo::arquivo('lg', 'Models', 'lg_model_cidade');

        lg_model_uf::create(['SIGLA' => 'PE']);
        lg_model_cidade::create(['UF' => 'PE']);

        $this->assertSame('PE', lg_model_cidade::with('uf')->sole()->uf->traducao());
        $this->assertThrows(fn () => lg_model_cidade::create(['UF' => 'XX']), QueryException::class);
        $this->assertThrows(fn () => lg_model_uf::create(['SIGLA' => 'PE']), QueryException::class);
    }

    public function test_refuses_a_link_field_missing_from_the_referenced_migration(): void
    {
        $uf = est_model_tabela::factory()->create();
        app(GerarArquivosDaTabela::class)->handle($uf);
        $criadoDepois = est_model_campo::factory()->for($uf, 'tabela')->create();
        $cidade = est_model_tabela::factory()->create();
        est_model_campo::factory()->for($cidade, 'tabela')->create(['tabela_ligacao_id' => $uf->id, 'campo_ligacao_id' => $criadoDepois->id]);

        $this->assertThrows(
            fn () => app(GerarArquivosDaTabela::class)->handle($cidade),
            GeracaoDeArquivosException::class,
            'Gere os arquivos dela novamente',
        );
        $this->assertFileDoesNotExist(PastaDoModulo::arquivo($cidade->sigla, 'Models', $cidade->model));
    }

    public function test_migration_goes_to_the_folders_of_the_chosen_destination(): void
    {
        foreach ([[Destino::Pai, 1, 0], [Destino::Clientes, 0, 1], [Destino::Ambos, 1, 1]] as [$destino, $noPai, $nosClientes]) {
            $tabela = est_model_tabela::factory()->create(['destino' => $destino]);

            app(GerarArquivosDaTabela::class)->handle($tabela);

            $padrao = "*_create_{$tabela->nomeFisico()}_table.php";
            $this->assertCount($noPai, File::glob(database_path("migrations/{$padrao}")), $destino->value);
            $this->assertCount($nosClientes, File::glob(database_path("migrations/tenant/{$padrao}")), $destino->value);
        }
    }

    public function test_existing_files_are_kept_unless_overwriting_is_requested(): void
    {
        $tabela = est_model_tabela::factory()->create();
        app(GerarArquivosDaTabela::class)->handle($tabela);
        $model = PastaDoModulo::arquivo($tabela->sigla, 'Models', $tabela->model);
        File::put($model, 'editado à mão');

        $mantidos = app(GerarArquivosDaTabela::class)->handle($tabela);

        $this->assertSame([], $mantidos['criados']);
        $this->assertSame('editado à mão', File::get($model));

        app(GerarArquivosDaTabela::class)->handle($tabela, sobrescrever: true);

        $this->assertStringContainsString("class {$tabela->model} extends ModelBase", File::get($model));
        $this->assertCount(1, File::glob(database_path('migrations/*.php')));
    }

    public function test_refuses_system_tables_unsafe_names_and_references_not_yet_generated(): void
    {
        $naoGerada = est_model_tabela::factory()->create();
        $comReferencia = est_model_tabela::factory()->create();
        est_model_campo::factory()->for($comReferencia, 'tabela')->create(['tabela_ligacao_id' => $naoGerada->id]);

        $recusadas = [
            'tabela do sistema' => est_model_tabela::where('nome', 'modulo')->sole(),
            'nome com código' => est_model_tabela::factory()->create(['model' => 'a_b {} phpinfo();']),
            'referência não gerada' => $comReferencia,
        ];

        foreach ($recusadas as $caso => $tabela) {
            try {
                app(GerarArquivosDaTabela::class)->handle($tabela);
                $this->fail("Deveria recusar: {$caso}");
            } catch (GeracaoDeArquivosException) {
                $this->assertDirectoryDoesNotExist($this->pasta, $caso);
            }
        }
    }

    public function test_relation_to_a_table_of_another_module_imports_its_model(): void
    {
        $uf = est_model_tabela::factory()->create(['sigla' => 'geo', 'nome' => 'uf']);
        $cliente = est_model_tabela::factory()->create(['sigla' => 'com', 'nome' => 'cliente']);
        est_model_campo::factory()->for($cliente, 'tabela')->create(['nome_fisico' => 'UF_ID', 'tabela_ligacao_id' => $uf->id]);

        app(GerarArquivosDaTabela::class)->handle($uf);
        app(GerarArquivosDaTabela::class)->handle($cliente);
        require PastaDoModulo::arquivo('geo', 'Models', 'geo_model_uf');
        require PastaDoModulo::arquivo('com', 'Models', 'com_model_cliente');

        $classe = $cliente->classeDoModel();
        $this->assertSame($uf->classeDoModel(), (new $classe)->uf()->getRelated()::class);
    }

    public function test_screen_controllers_are_generated_once_and_never_overwritten(): void
    {
        $tela = est_model_gerenciamento::factory()->create();
        $formulario = est_model_formulario::factory()->for($tela, 'gerenciamento')->create();

        foreach ([[$tela, 'BaseGerenciamento'], [$formulario, 'BaseForm']] as [$dono, $base]) {
            $arquivo = PastaDoModulo::arquivo('tst', $dono->tipoDePasta(), $dono->controller);

            $this->assertTrue(app(GerarControllerDaTela::class)->handle($dono));
            $this->assertStringContainsString("class {$dono->controller} extends {$base}", File::get($arquivo));

            File::put($arquivo, 'editado à mão');

            $this->assertFalse(app(GerarControllerDaTela::class)->handle($dono));
            $this->assertSame('editado à mão', File::get($arquivo));
        }
    }

    public function test_screen_controller_name_that_is_not_a_screen_class_is_refused(): void
    {
        foreach (['a_gerenciamento_b {} phpinfo();', 'est_controller_modulo', '../a_gerenciamento_b'] as $nome) {
            $tela = est_model_gerenciamento::factory()->create(['controller' => $nome]);

            $this->assertThrows(fn () => app(GerarControllerDaTela::class)->handle($tela), GeracaoDeArquivosException::class);
        }

        $this->assertDirectoryDoesNotExist($this->pasta);
    }
}
