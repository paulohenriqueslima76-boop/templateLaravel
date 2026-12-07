<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_formulario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gerenciamento_id')->constrained('est_gerenciamento')->cascadeOnDelete();
            $table->string('nome', 100);
            $table->string('nome_fisico', 60);
            $table->unsignedTinyInteger('quantidade_colunas')->default(2);
            // Classe do controller do formulário, filha de BaseForm.
            $table->string('controller', 150)->unique();
            $table->timestamps();

            $table->unique(['gerenciamento_id', 'nome_fisico']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_formulario');
    }
};
