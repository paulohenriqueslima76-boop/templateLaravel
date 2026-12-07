<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_formulario_grupo_botao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulario_id')->constrained('est_formulario')->cascadeOnDelete();
            $table->string('nome', 60);
            $table->string('cor', 7);
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();

            $table->unique(['formulario_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_formulario_grupo_botao');
    }
};
