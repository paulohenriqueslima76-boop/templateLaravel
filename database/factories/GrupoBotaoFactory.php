<?php

namespace Database\Factories;

use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_gerenciamento_grupo_botao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_gerenciamento_grupo_botao>
 */
class GrupoBotaoFactory extends Factory
{
    protected $model = est_model_gerenciamento_grupo_botao::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gerenciamento_id' => est_model_gerenciamento::factory(),
            'nome' => 'Grupo '.fake()->unique()->numerify('######'),
            'cor' => '#6366f1',
            'ordem' => 1,
        ];
    }
}
