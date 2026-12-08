<?php

namespace Database\Factories;

use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_gerenciamento_filtro;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_gerenciamento_filtro>
 */
class GerenciamentoFiltroFactory extends Factory
{
    protected $model = est_model_gerenciamento_filtro::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gerenciamento_id' => est_model_gerenciamento::factory(),
            'campo_id' => est_model_campo::factory(),
            'ordem' => 1,
        ];
    }
}
