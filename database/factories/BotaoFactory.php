<?php

namespace Database\Factories;

use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_gerenciamento_botao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_gerenciamento_botao>
 */
class BotaoFactory extends Factory
{
    protected $model = est_model_gerenciamento_botao::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = 'botao_'.fake()->unique()->numerify('######');

        return [
            'gerenciamento_id' => est_model_gerenciamento::factory(),
            'nome' => $nome,
            'titulo' => ucfirst($nome),
            'icone' => 'heroicon-o-bolt',
            'cor' => '#6366f1',
            'action' => 'executar',
            'multiplo' => false,
            'obrigatorio_selecao' => true,
            'ordem' => 1,
        ];
    }
}
