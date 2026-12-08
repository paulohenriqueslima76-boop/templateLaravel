<?php

namespace Database\Factories;

use App\Enums\TipoComponente;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_formulario_campo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_formulario_campo>
 */
class ComponenteFactory extends Factory
{
    protected $model = est_model_formulario_campo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formulario_id' => est_model_formulario::factory(),
            'campo_id' => est_model_campo::factory(),
            'tipo' => TipoComponente::Texto,
            'nome' => 'Componente '.fake()->unique()->numerify('######'),
            'ordem' => 1,
        ];
    }
}
