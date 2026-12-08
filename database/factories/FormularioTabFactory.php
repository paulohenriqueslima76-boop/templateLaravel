<?php

namespace Database\Factories;

use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_formulario_tab;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_formulario_tab>
 */
class FormularioTabFactory extends Factory
{
    protected $model = est_model_formulario_tab::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formulario_id' => est_model_formulario::factory(),
            'nome' => 'Tab '.fake()->unique()->numerify('######'),
            'ordem' => 1,
        ];
    }
}
