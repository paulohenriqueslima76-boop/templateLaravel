<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Registra as tabelas do gerenciamento, e os campos delas, em est_tabela e est_campo.
 */
return new class extends Migration
{
    /**
     * Formato: tabela => [coluna => [título, tipo, tabela referenciada, ordem na tradução]].
     *
     * @var array<string, array<string, array{string, string, ?string, ?int}>>
     */
    private array $tabelas = [
        'gerenciamento' => [
            'tabela_id' => ['Tabela', 'unsignedBigInteger', 'tabela', null],
            'nome' => ['Nome', 'string', null, null],
            'titulo' => ['Título', 'string', null, 1],
        ],
        'gerenciamento_campo' => [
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
            'multiplo' => ['Múltiplo', 'boolean', null, null],
            'obrigatorio_selecao' => ['Obrigatório seleção', 'boolean', null, null],
            'ordem' => ['Ordem', 'unsignedInteger', null, null],
        ],
    ];

    public function up(): void
    {
        foreach (array_keys($this->tabelas) as $nome) {
            DB::table('est_tabela')->insert([
                'sigla' => 'est',
                'nome' => $nome,
                'tipo' => 'cadastro',
                'destino' => 'pai',
                'model' => "est_model_{$nome}",
                'controller' => "est_controller_{$nome}",
                'padrao' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $ids = DB::table('est_tabela')->where('sigla', 'est')->pluck('id', 'nome');

        foreach ($this->tabelas as $tabela => $colunas) {
            foreach ($colunas as $coluna => [$titulo, $tipo, $referencia, $ordem]) {
                DB::table('est_campo')->insert([
                    'tabela_id' => $ids[$tabela],
                    'titulo' => $titulo,
                    'nome' => $coluna,
                    'nome_fisico' => mb_strtoupper($coluna),
                    'tipo' => $tipo,
                    'tabela_ligacao_id' => $referencia === null ? null : $ids[$referencia],
                    'ordem_traducao' => $ordem,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        $ids = DB::table('est_tabela')->where('sigla', 'est')->whereIn('nome', array_keys($this->tabelas))->pluck('id');

        // Os campos saem primeiro: alguns referenciam as próprias tabelas removidas.
        DB::table('est_campo')->whereIn('tabela_id', $ids)->delete();
        DB::table('est_tabela')->whereIn('id', $ids)->delete();
    }
};
