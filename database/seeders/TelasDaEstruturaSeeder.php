<?php

namespace Database\Seeders;

use App\Enums\TipoCampo;
use App\Enums\TipoComponente;
use App\Models\est_model_campo;
use App\Models\est_model_formulario;
use App\Models\est_model_gerenciamento;
use App\Models\est_model_modulo;
use App\Models\est_model_tabela;
use Illuminate\Database\Seeder;

/**
 * Telas prontas das tabelas do sistema: gerenciamento, formulário, botão
 * "Visualizar" e o ícone no módulo Operacional. Depende do EstruturaSeeder.
 *
 * Uma tela que já existe não é alterada, para não desfazer ajustes feitos nela.
 * Os controllers destas telas são versionados em app/Http/Controllers.
 */
class TelasDaEstruturaSeeder extends Seeder
{
    /**
     * Formato: tabela => [título, ícone, cor].
     *
     * @var array<string, array{string, string, string}>
     */
    public const TELAS = [
        'modulo' => ['Módulos', 'heroicon-o-squares-2x2', '#6366f1'],
        'tabela' => ['Tabelas', 'heroicon-o-table-cells', '#0ea5e9'],
        'campo' => ['Campos', 'heroicon-o-bars-3-bottom-left', '#14b8a6'],
        'gerenciamento' => ['Gerenciamentos', 'heroicon-o-queue-list', '#22c55e'],
        'gerenciamento_icone' => ['Ícones', 'heroicon-o-sparkles', '#eab308'],
        'gerenciamento_campo' => ['Colunas das telas', 'heroicon-o-view-columns', '#f59e0b'],
        'gerenciamento_filtro' => ['Filtros das telas', 'heroicon-o-funnel', '#f97316'],
        'gerenciamento_grupo_botao' => ['Grupos de botões das telas', 'heroicon-o-rectangle-group', '#ef4444'],
        'gerenciamento_botao' => ['Botões das telas', 'heroicon-o-cursor-arrow-rays', '#ec4899'],
        'formulario' => ['Formulários', 'heroicon-o-document-text', '#a855f7'],
        'formulario_tab' => ['Tab pages', 'heroicon-o-folder', '#8b5cf6'],
        'formulario_grupo_campo' => ['Grupos de componentes', 'heroicon-o-square-3-stack-3d', '#3b82f6'],
        'formulario_campo' => ['Componentes', 'heroicon-o-puzzle-piece', '#06b6d4'],
        'formulario_grupo_botao' => ['Grupos de botões dos formulários', 'heroicon-o-rectangle-stack', '#10b981'],
        'formulario_botao' => ['Botões dos formulários', 'heroicon-o-play', '#84cc16'],
    ];

    public function run(): void
    {
        $modulo = est_model_modulo::query()->where('sigla', est_model_modulo::SIGLA_OPERACIONAL)->first();
        $tabelas = est_model_tabela::query()->where('sigla', 'est')->where('padrao', true)->get()->keyBy('nome');

        foreach (self::TELAS as $nome => [$titulo, $icone, $cor]) {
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

            // O módulo pode ter sido excluído de propósito.
            if ($modulo !== null) {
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
