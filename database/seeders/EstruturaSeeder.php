<?php

namespace Database\Seeders;

use App\Enums\Destino;
use App\Enums\TipoCampo;
use App\Enums\TipoTabela;
use App\Models\est_model_campo;
use App\Models\est_model_modulo;
use App\Models\est_model_tabela;
use Illuminate\Database\Seeder;

/**
 * Registros da própria estrutura: os módulos iniciais e, em est_tabela e
 * est_campo, as tabelas do sistema. Pode ser executado várias vezes: o que já
 * existe não é alterado.
 */
class EstruturaSeeder extends Seeder
{
    /**
     * Formato: tabela => [coluna => [título, tipo, tabela referenciada, ordem na tradução]].
     *
     * @var array<string, array<string, array{string, string, ?string, ?int}>>
     */
    public const TABELAS = [
        'modulo' => [
            'nome' => ['Nome', 'string', null, 1],
            'sigla' => ['Sigla', 'string', null, null],
            'descricao' => ['Descrição', 'text', null, null],
            'icone' => ['Ícone', 'string', null, null],
            'cor' => ['Cor', 'string', null, null],
            'destino' => ['Onde exibir', 'string', null, null],
            'padrao' => ['Padrão do sistema', 'boolean', null, null],
        ],
        'tabela' => [
            'sigla' => ['Sigla', 'string', null, 1],
            'nome' => ['Nome', 'string', null, 2],
            'tipo' => ['Tipo', 'string', null, null],
            'destino' => ['Onde criar', 'string', null, null],
            'model' => ['Model', 'string', null, null],
            'controller' => ['Controller', 'string', null, null],
            'padrao' => ['Padrão do sistema', 'boolean', null, null],
        ],
        'campo' => [
            'tabela_id' => ['Tabela', 'unsignedBigInteger', 'tabela', null],
            'titulo' => ['Título', 'string', null, 1],
            'nome' => ['Nome', 'string', null, null],
            'nome_fisico' => ['Nome físico', 'string', null, null],
            'tipo' => ['Tipo', 'string', null, null],
            'texto_ajuda' => ['Texto de ajuda', 'text', null, null],
            'tabela_ligacao_id' => ['Tabela de ligação', 'unsignedBigInteger', 'tabela', null],
            'campo_ligacao_id' => ['Campo de ligação', 'unsignedBigInteger', 'campo', null],
            'ordem_traducao' => ['Ordem na tradução', 'unsignedInteger', null, null],
        ],
        'gerenciamento' => [
            'tabela_id' => ['Tabela', 'unsignedBigInteger', 'tabela', null],
            'nome' => ['Nome', 'string', null, null],
            'titulo' => ['Título', 'string', null, 1],
            'controller' => ['Controller', 'string', null, null],
        ],
        'gerenciamento_icone' => [
            'gerenciamento_id' => ['Gerenciamento', 'unsignedBigInteger', 'gerenciamento', null],
            'modulo_id' => ['Módulo', 'unsignedBigInteger', 'modulo', null],
            'nome' => ['Nome', 'string', null, 1],
            'icone' => ['Ícone', 'string', null, null],
            'cor' => ['Cor', 'string', null, null],
        ],
        'gerenciamento_campo' => [
            'gerenciamento_id' => ['Gerenciamento', 'unsignedBigInteger', 'gerenciamento', null],
            'campo_id' => ['Campo', 'unsignedBigInteger', 'campo', 1],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
            'pesquisavel' => ['Pesquisável', 'boolean', null, null],
            'ordenavel' => ['Ordenável', 'boolean', null, null],
        ],
        'gerenciamento_filtro' => [
            'gerenciamento_id' => ['Gerenciamento', 'unsignedBigInteger', 'gerenciamento', null],
            'campo_id' => ['Campo', 'unsignedBigInteger', 'campo', 1],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
        ],
        'gerenciamento_grupo_botao' => [
            'gerenciamento_id' => ['Gerenciamento', 'unsignedBigInteger', 'gerenciamento', null],
            'nome' => ['Nome', 'string', null, 1],
            'cor' => ['Cor', 'string', null, null],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
        ],
        'gerenciamento_botao' => [
            'gerenciamento_id' => ['Gerenciamento', 'unsignedBigInteger', 'gerenciamento', null],
            'grupo_botao_id' => ['Grupo', 'unsignedBigInteger', 'gerenciamento_grupo_botao', null],
            'nome' => ['Nome', 'string', null, null],
            'titulo' => ['Título', 'string', null, 1],
            'icone' => ['Ícone', 'string', null, null],
            'cor' => ['Cor', 'string', null, null],
            'action' => ['Action', 'string', null, null],
            'formulario_id' => ['Abrir formulário', 'unsignedBigInteger', 'formulario', null],
            'multiplo' => ['Múltiplo', 'boolean', null, null],
            'obrigatorio_selecao' => ['Obrigatório seleção', 'boolean', null, null],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
        ],
        'formulario' => [
            'gerenciamento_id' => ['Gerenciamento', 'unsignedBigInteger', 'gerenciamento', null],
            'nome' => ['Nome', 'string', null, 1],
            'nome_fisico' => ['Nome físico', 'string', null, null],
            'quantidade_colunas' => ['Quantidade de colunas', 'unsignedTinyInteger', null, null],
            'controller' => ['Controller', 'string', null, null],
        ],
        'formulario_tab' => [
            'formulario_id' => ['Formulário', 'unsignedBigInteger', 'formulario', null],
            'nome' => ['Nome', 'string', null, 1],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
        ],
        'formulario_grupo_campo' => [
            'formulario_id' => ['Formulário', 'unsignedBigInteger', 'formulario', null],
            'tab_id' => ['Tab page', 'unsignedBigInteger', 'formulario_tab', null],
            'nome' => ['Nome', 'string', null, 1],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
        ],
        'formulario_campo' => [
            'formulario_id' => ['Formulário', 'unsignedBigInteger', 'formulario', null],
            'campo_id' => ['Campo', 'unsignedBigInteger', 'campo', null],
            'tab_id' => ['Tab page', 'unsignedBigInteger', 'formulario_tab', null],
            'grupo_campo_id' => ['Grupo', 'unsignedBigInteger', 'formulario_grupo_campo', null],
            'tipo' => ['Tipo', 'string', null, null],
            'nome' => ['Nome', 'string', null, 1],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
            'mascara' => ['Máscara', 'string', null, null],
            'obrigatorio' => ['Obrigatório', 'boolean', null, null],
            'somente_leitura' => ['Somente leitura', 'boolean', null, null],
            'invisivel' => ['Invisível', 'boolean', null, null],
        ],
        'formulario_grupo_botao' => [
            'formulario_id' => ['Formulário', 'unsignedBigInteger', 'formulario', null],
            'nome' => ['Nome', 'string', null, 1],
            'cor' => ['Cor', 'string', null, null],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
        ],
        'formulario_botao' => [
            'formulario_id' => ['Formulário', 'unsignedBigInteger', 'formulario', null],
            'grupo_botao_id' => ['Grupo', 'unsignedBigInteger', 'formulario_grupo_botao', null],
            'nome' => ['Nome', 'string', null, null],
            'titulo' => ['Título', 'string', null, 1],
            'icone' => ['Ícone', 'string', null, null],
            'cor' => ['Cor', 'string', null, null],
            'action' => ['Action', 'string', null, null],
            'exige_registro' => ['Exige registro salvo', 'boolean', null, null],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
        ],
    ];

    public function run(): void
    {
        $this->modulos();

        $tabelas = $this->tabelas();

        $this->campos($tabelas);
    }

    /**
     * Estrutura guarda os cadastros e as telas do próprio sistema; Operacional é
     * para as telas de uso do dia a dia, e começa vazio.
     */
    private function modulos(): void
    {
        $modulos = [
            est_model_modulo::SIGLA_ESTRUTURA => ['Estrutura', 'Estrutura do sistema.', 'heroicon-o-squares-2x2', '#6366f1', Destino::Pai, true],
            est_model_modulo::SIGLA_OPERACIONAL => ['Operacional', 'Telas de uso do dia a dia.', 'heroicon-o-briefcase', '#0ea5e9', Destino::Ambos, false],
        ];

        foreach ($modulos as $sigla => [$nome, $descricao, $icone, $cor, $destino, $padrao]) {
            if (est_model_modulo::query()->where('sigla', $sigla)->exists()) {
                continue;
            }

            (new est_model_modulo)
                ->forceFill(compact('nome', 'sigla', 'descricao', 'icone', 'cor', 'destino', 'padrao'))
                ->save();
        }
    }

    /**
     * @return array<string, est_model_tabela>
     */
    private function tabelas(): array
    {
        $tabelas = [];

        foreach (array_keys(self::TABELAS) as $nome) {
            $tabela = est_model_tabela::query()->firstOrNew(['sigla' => 'est', 'nome' => $nome]);

            if (! $tabela->exists) {
                $tabela->forceFill([
                    'tipo' => TipoTabela::Cadastro,
                    'destino' => Destino::Pai,
                    'model' => "est_model_{$nome}",
                    'controller' => "est_controller_{$nome}",
                    'padrao' => true,
                ])->save();
            }

            $tabelas[$nome] = $tabela;
        }

        return $tabelas;
    }

    /**
     * @param  array<string, est_model_tabela>  $tabelas
     */
    private function campos(array $tabelas): void
    {
        foreach (self::TABELAS as $nome => $colunas) {
            foreach ($colunas as $coluna => [$titulo, $tipo, $referencia, $ordem]) {
                est_model_campo::query()->firstOrCreate(
                    ['tabela_id' => $tabelas[$nome]->id, 'nome_fisico' => mb_strtoupper($coluna)],
                    [
                        'titulo' => $titulo,
                        'nome' => $coluna,
                        'tipo' => TipoCampo::from($tipo),
                        'tabela_ligacao_id' => $referencia === null ? null : $tabelas[$referencia]->id,
                        'ordem_traducao' => $ordem,
                    ],
                );
            }
        }
    }
}
