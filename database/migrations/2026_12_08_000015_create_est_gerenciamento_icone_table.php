<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_gerenciamento_icone', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gerenciamento_id')->constrained('est_gerenciamento')->cascadeOnDelete();
            $table->foreignId('modulo_id')->constrained('est_modulo')->cascadeOnDelete();
            $table->string('nome', 60);
            $table->string('icone', 60);
            $table->string('cor', 7);
            $table->timestamps();

            $table->unique(['modulo_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_gerenciamento_icone');
    }
};
