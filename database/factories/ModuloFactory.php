<?php

namespace Database\Factories;

use App\Enums\Destino;
use App\Modulos\est\Models\est_model_modulo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_modulo>
 */
class ModuloFactory extends Factory
{
    protected $model = est_model_modulo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nome' => 'Módulo '.fake()->unique()->numerify('####'),
            'sigla' => fake()->unique()->lexify('?????'),
            'descricao' => fake()->sentence(),
            'icone' => 'heroicon-o-cube',
            'cor' => fake()->hexColor(),
            'destino' => Destino::Pai,
        ];
    }

    public function paraClientes(): static
    {
        return $this->state(['destino' => Destino::Clientes]);
    }

    public function paraAmbos(): static
    {
        return $this->state(['destino' => Destino::Ambos]);
    }
}
