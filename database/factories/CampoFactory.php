<?php

namespace Database\Factories;

use App\Enums\TipoCampo;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_tabela;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_campo>
 */
class CampoFactory extends Factory
{
    protected $model = est_model_campo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = 'campo_'.fake()->unique()->numerify('######');

        return [
            'tabela_id' => est_model_tabela::factory(),
            'titulo' => fake()->words(2, true),
            'nome' => $nome,
            'nome_fisico' => $nome,
            'tipo' => TipoCampo::String,
        ];
    }
}
