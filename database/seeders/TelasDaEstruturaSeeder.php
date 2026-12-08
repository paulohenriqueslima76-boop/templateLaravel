<?php

namespace Database\Seeders;

use App\Enums\TipoCampo;
use App\Enums\TipoComponente;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_modulo;
use App\Modulos\est\Models\est_model_tabela;
use Illuminate\Database\Seeder;

/**
 * Telas prontas das tabelas do sistema: gerenciamento, formulário e botão
 * "Visualizar". Só as de ICONES ganham um ícone, no módulo Estrutura (que abre o
 * cadastro do Filament). Depende do EstruturaSeeder.
 *
 * Uma tela que já existe não é alterada, para não desfazer ajustes feitos nela.
 * Os controllers destas telas são versionados em app/Modulos/est.
 */
class TelasDaEstruturaSeeder extends Seeder
{
    /**
     * Formato: tabela => título.
     *
     * @var array<string, string>
     */
    public const TELAS = [
        'modulo' => 'Módulos',
        'tabela' => 'Tabelas',
        'campo' => 'Campos',
        'gerenciamento' => 'Gerenciamentos',
        'gerenciamento_icone' => 'Ícones',
        'gerenciamento_campo' => 'Colunas das telas',
        'gerenciamento_filtro' => 'Filtros das telas',
        'gerenciamento_grupo_botao' => 'Grupos de botões das telas',
        'gerenciamento_botao' => 'Botões das telas',
        'formulario' => 'Formulários',
        'formulario_tab' => 'Tab pages',
        'formulario_grupo_campo' => 'Grupos de componentes',
        'formulario_campo' => 'Componentes',
        'formulario_grupo_botao' => 'Grupos de botões dos formulários',
        'formulario_botao' => 'Botões dos formulários',
    ];

    /**
     * Formato: tabela => [ícone, cor].
     *
     * @var array<string, array{string, string}>
     */
    public const ICONES = [
        'tabela' => ['heroicon-o-table-cells', '#0ea5e9'],
        'gerenciamento' => ['heroicon-o-queue-list', '#22c55e'],
        'gerenciamento_icone' => ['heroicon-o-sparkles', '#eab308'],
        'formulario' => ['heroicon-o-document-text', '#a855f7'],
    ];

    public function run(): void
    {
        $modulo = est_model_modulo::query()->where('sigla', est_model_modulo::SIGLA_ESTRUTURA)->first();
        $tabelas = est_model_tabela::query()->where('sigla', 'est')->where('padrao', true)->get()->keyBy('nome');

        foreach (self::TELAS as $nome => $titulo) {
            $tabela = $tabelas->get($nome);

            if ($tabela === null || $tabela->gerenciamentos()->where('nome', $nome)->exists()) {
                continue;
            }

            $campos = $tabela->campos()->orderBy('id')->get();
            $tela = $tabela->gerenciamentos()->create(['nome' => $nome, 'titulo' => $titulo]);

            $this->colunas($tela, $campos->all());

            $formulario = $this->formulario($tela, $campos->all());

            $tela->botoes()->create([
                'nome' => 'visualizar',
                'titulo' => 'Visualizar',
                'icone' => 'heroicon-o-eye',
                'cor' => '#6366f1',
                'formulario_id' => $formulario->id,
                'ordem' => 1,
            ]);

            if ($modulo !== null && isset(self::ICONES[$nome])) {
                [$icone, $cor] = self::ICONES[$nome];

                $tela->icones()->create(['modulo_id' => $modulo->id, 'nome' => $titulo, 'icone' => $icone, 'cor' => $cor]);
            }
        }
    }

    /**
     * Todos os campos viram colunas; textos são pesquisáveis, e sim/não e chaves
     * estrangeiras também viram filtros.
     *
     * @param  array<int, est_model_campo>  $campos
     */
    private function colunas(est_model_gerenciamento $tela, array $campos): void
    {
        $ordemDoFiltro = 0;

        foreach (array_values($campos) as $posicao => $campo) {
            $tela->campos()->create([
                'campo_id' => $campo->id,
                'ordem' => $posicao + 1,
                'pesquisavel' => $campo->tipo === TipoCampo::String,
                'ordenavel' => true,
            ]);

            if ($campo->tipo === TipoCampo::Boolean || $campo->tabela_ligacao_id !== null) {
                $tela->filtros()->create(['campo_id' => $campo->id, 'ordem' => ++$ordemDoFiltro]);
            }
        }
    }

    /**
     * @param  array<int, est_model_campo>  $campos
     */
    private function formulario(est_model_gerenciamento $tela, array $campos): est_model_formulario
    {
        $formulario = $tela->formularios()->create([
            'nome' => $tela->titulo,
            'nome_fisico' => 'CADASTRO',
            'quantidade_colunas' => 2,
        ]);

        foreach (array_values($campos) as $posicao => $campo) {
            $formulario->componentes()->create([
                'campo_id' => $campo->id,
                'tipo' => $campo->coluna() === 'cor' ? TipoComponente::Cor : TipoComponente::compativeis($campo)[0],
                'nome' => $campo->titulo,
                'ordem' => $posicao + 1,
            ]);
        }

        return $formulario;
    }
}
