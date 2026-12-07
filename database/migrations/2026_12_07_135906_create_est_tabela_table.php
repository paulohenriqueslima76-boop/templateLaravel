<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_tabela', function (Blueprint $table) {
            $table->id();
            $table->string('sigla', 10);
            $table->string('nome', 50);
            $table->string('tipo', 20);
            $table->string('destino', 10);
            $table->string('model', 100)->unique();
            $table->string('controller', 100)->unique();
            $table->boolean('padrao')->default(false);
            $table->timestamps();

            $table->unique(['sigla', 'nome']);
        });

        // As tabelas do próprio sistema também ficam registradas.
        foreach (['modulo', 'tabela', 'campo'] as $nome) {
            DB::table('est_tabela')->insert([
                'sigla' => 'est',
                'nome' => $nome,
                'tipo' => 'cadastro',
                'destino' => 'pai',
                'model' => "est_model_{$nome}",
                'controller' => "est_controller_{$nome}",
                'padrao' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('est_tabela');
    }
};
