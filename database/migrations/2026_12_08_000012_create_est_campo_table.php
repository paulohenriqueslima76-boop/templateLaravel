<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
    }

    public function down(): void
    {
        Schema::dropIfExists('est_campo');
    }
};
