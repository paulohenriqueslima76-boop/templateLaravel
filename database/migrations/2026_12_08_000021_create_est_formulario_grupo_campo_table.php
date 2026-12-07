<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_formulario_grupo_campo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulario_id')->constrained('est_formulario')->cascadeOnDelete();
            // Excluir a tab page não exclui o grupo: ele passa para fora das tabs.
            $table->foreignId('tab_id')->nullable()->constrained('est_formulario_tab')->nullOnDelete();
            $table->string('nome', 60);
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();

            $table->unique(['formulario_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_formulario_grupo_campo');
    }
};
