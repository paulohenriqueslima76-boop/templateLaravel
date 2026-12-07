<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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

        // Módulo padrão do sistema: é onde fica o cadastro de módulos.
        DB::table('est_modulo')->insert([
            'nome' => 'Estrutura',
            'sigla' => 'EST',
            'descricao' => 'Estrutura do sistema.',
            'icone' => 'heroicon-o-squares-2x2',
            'cor' => '#6366f1',
            'destino' => 'pai',
            'padrao' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('est_modulo');
    }
};
