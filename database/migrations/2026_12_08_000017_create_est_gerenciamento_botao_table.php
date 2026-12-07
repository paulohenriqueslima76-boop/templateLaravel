<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_gerenciamento_botao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gerenciamento_id')->constrained('est_gerenciamento')->cascadeOnDelete();
            // Excluir o grupo não exclui os botões: eles voltam a ficar soltos.
            $table->foreignId('grupo_botao_id')->nullable()->constrained('est_gerenciamento_grupo_botao')->nullOnDelete();
            $table->string('nome', 60);
            $table->string('titulo', 100);
            $table->string('icone', 60);
            $table->string('cor', 7);
            // O botão chama uma função do controller ou abre um formulário.
            $table->string('action', 60)->nullable();
            $table->foreignId('formulario_id')->nullable()->constrained('est_formulario')->cascadeOnDelete();
            $table->boolean('multiplo')->default(false);
            $table->boolean('obrigatorio_selecao')->default(true);
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();

            $table->unique(['gerenciamento_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_gerenciamento_botao');
    }
};
