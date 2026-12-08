<?php

namespace Database\Factories;

use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_formulario_botao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_formulario_botao>
 */
class BotaoFormularioFactory extends Factory
{
    protected $model = est_model_formulario_botao::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'formulario_id' => est_model_formulario::factory(),
            'nome' => 'botao_'.fake()->unique()->numerify('######'),
            'titulo' => 'Botão '.fake()->unique()->numerify('######'),
            'icone' => 'heroicon-o-bolt',
            'cor' => '#6366f1',
            'action' => 'executar',
            'exige_registro' => true,
            'ordem' => 1,
        ];
    }
}
