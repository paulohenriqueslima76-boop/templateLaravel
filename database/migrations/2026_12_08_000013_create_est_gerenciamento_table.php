<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_gerenciamento', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tabela_id')->constrained('est_tabela')->cascadeOnDelete();
            $table->string('nome', 60);
            $table->string('titulo', 100);
            // Classe do controller da tela, filha de BaseGerenciamento.
            $table->string('controller', 150)->unique();
            $table->timestamps();

            $table->unique(['tabela_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_gerenciamento');
    }
};
