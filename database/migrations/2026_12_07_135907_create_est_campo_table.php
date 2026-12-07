<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_campo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tabela_id')->constrained('est_tabela')->cascadeOnDelete();
            $table->string('titulo', 100);
            $table->string('nome', 60);
            $table->string('nome_fisico', 60);
            $table->string('tipo', 30);
            $table->text('texto_ajuda')->nullable();
            $table->foreignId('tabela_ligacao_id')->nullable()->constrained('est_tabela')->restrictOnDelete();
            // Nulo significa ligação pelo id da tabela.
            $table->foreignId('campo_ligacao_id')->nullable()->constrained('est_campo')->nullOnDelete();
            $table->unsignedInteger('ordem_traducao')->nullable();
            $table->timestamps();

            $table->unique(['tabela_id', 'nome_fisico']);
        });

        $this->registrarCamposDoSistema();
    }

    public function down(): void
    {
        Schema::dropIfExists('est_campo');
    }

    /**
     * Registra os campos de est_modulo, est_tabela e est_campo.
     * Formato: coluna => [título, tipo, tabela referenciada, ordem na tradução].
     */
    private function registrarCamposDoSistema(): void
    {
        $campos = [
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
        ];

        $tabelas = DB::table('est_tabela')->where('sigla', 'est')->pluck('id', 'nome');

        foreach ($campos as $tabela => $colunas) {
            foreach ($colunas as $coluna => [$titulo, $tipo, $referencia, $ordem]) {
                DB::table('est_campo')->insert([
                    'tabela_id' => $tabelas[$tabela],
                    'titulo' => $titulo,
                    'nome' => $coluna,
                    'nome_fisico' => mb_strtoupper($coluna),
                    'tipo' => $tipo,
                    'tabela_ligacao_id' => $referencia === null ? null : $tabelas[$referencia],
                    'ordem_traducao' => $ordem,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
