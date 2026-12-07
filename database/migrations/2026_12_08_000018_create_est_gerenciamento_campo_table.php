<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('est_gerenciamento_campo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gerenciamento_id')->constrained('est_gerenciamento')->cascadeOnDelete();
            $table->foreignId('campo_id')->constrained('est_campo')->cascadeOnDelete();
            $table->unsignedInteger('ordem')->default(0);
            $table->boolean('pesquisavel')->default(false);
            $table->boolean('ordenavel')->default(false);
            $table->timestamps();

            $table->unique(['gerenciamento_id', 'campo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('est_gerenciamento_campo');
    }
};
