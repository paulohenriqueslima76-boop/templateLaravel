<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_gerenciamento_grupo_botao', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gerenciamento_id')->constrained('est_gerenciamento')->cascadeOnDelete();
            $table->string('nome', 60);
            $table->string('cor', 7);
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();

            $table->unique(['gerenciamento_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_gerenciamento_grupo_botao');
    }
};
