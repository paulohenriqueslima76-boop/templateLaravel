<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_modulo', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->string('sigla', 10)->unique();
            $table->text('descricao')->nullable();
            $table->string('icone');
            $table->string('cor', 7);
            $table->string('destino', 10);
            $table->boolean('padrao')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_modulo');
    }
};
