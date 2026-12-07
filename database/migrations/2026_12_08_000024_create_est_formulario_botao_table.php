<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_formulario_botao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulario_id')->constrained('est_formulario')->cascadeOnDelete();
            $table->foreignId('grupo_botao_id')->nullable()->constrained('est_formulario_grupo_botao')->nullOnDelete();
            $table->string('nome', 60);
            $table->string('titulo', 100);
            $table->string('icone', 60);
            $table->string('cor', 7);
            $table->string('action', 60);
            $table->boolean('exige_registro')->default(true);
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();

            $table->unique(['formulario_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_formulario_botao');
    }
};
