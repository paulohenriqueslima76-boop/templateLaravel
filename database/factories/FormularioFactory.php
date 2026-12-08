<?php

namespace Database\Factories;

use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_gerenciamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_formulario>
 */
class FormularioFactory extends Factory
{
    protected $model = est_model_formulario::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'gerenciamento_id' => est_model_gerenciamento::factory(),
            'nome' => 'Formulário '.fake()->unique()->numerify('######'),
            'nome_fisico' => 'FORM_'.fake()->unique()->numerify('######'),
            'quantidade_colunas' => 2,
        ];
    }
}
