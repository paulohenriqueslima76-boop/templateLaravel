<?php

namespace Database\Factories;

use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_formulario_grupo_campo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_formulario_grupo_campo>
 */
class GrupoCampoFactory extends Factory
{
    protected $model = est_model_formulario_grupo_campo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formulario_id' => est_model_formulario::factory(),
            'nome' => 'Grupo '.fake()->unique()->numerify('######'),
            'ordem' => 1,
        ];
    }
}
