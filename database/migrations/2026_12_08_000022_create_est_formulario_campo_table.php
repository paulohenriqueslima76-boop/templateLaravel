<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_formulario_campo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulario_id')->constrained('est_formulario')->cascadeOnDelete();
            $table->foreignId('campo_id')->constrained('est_campo')->cascadeOnDelete();
            // Um componente dentro de um grupo fica na tab page do grupo.
            $table->foreignId('tab_id')->nullable()->constrained('est_formulario_tab')->nullOnDelete();
            $table->foreignId('grupo_campo_id')->nullable()->constrained('est_formulario_grupo_campo')->nullOnDelete();
            $table->string('tipo', 30);
            $table->string('nome', 100);
            $table->unsignedInteger('ordem')->default(0);
            $table->string('mascara', 60)->nullable();
            $table->boolean('obrigatorio')->default(false);
            $table->boolean('somente_leitura')->default(false);
            $table->boolean('invisivel')->default(false);
            $table->timestamps();

            $table->unique(['formulario_id', 'campo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_formulario_campo');
    }
};
