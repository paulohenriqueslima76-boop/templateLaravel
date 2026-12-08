<?php

namespace Database\Factories;

use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_gerenciamento_icone;
use App\Modulos\est\Models\est_model_modulo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_gerenciamento_icone>
 */
class GerenciamentoIconeFactory extends Factory
{
    protected $model = est_model_gerenciamento_icone::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gerenciamento_id' => est_model_gerenciamento::factory(),
            'modulo_id' => est_model_modulo::factory(),
            'nome' => 'Ícone '.fake()->unique()->numerify('######'),
            'icone' => 'heroicon-o-cube',
            'cor' => '#6366f1',
        ];
    }
}
