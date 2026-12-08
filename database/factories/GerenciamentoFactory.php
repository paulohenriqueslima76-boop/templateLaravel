<?php

namespace Database\Factories;

use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_tabela;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_gerenciamento>
 */
class GerenciamentoFactory extends Factory
{
    protected $model = est_model_gerenciamento::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = 'tela_'.fake()->unique()->numerify('######');

        return [
            'tabela_id' => est_model_tabela::factory(),
            'nome' => $nome,
            'titulo' => ucfirst($nome),
        ];
    }
}
