<?php

namespace Database\Factories;

use App\Enums\Destino;
use App\Enums\TipoTabela;
use App\Modulos\est\Models\est_model_tabela;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<est_model_tabela>
 */
class TabelaFactory extends Factory
{
    protected $model = est_model_tabela::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nome = 'tabela_'.fake()->unique()->numerify('######');

        return [
            'sigla' => 'tst',
            'nome' => $nome,
            'tipo' => TipoTabela::Cadastro,
            'destino' => Destino::Pai,
            'model' => fn (array $dados): string => "{$dados['sigla']}_model_{$dados['nome']}",
            'controller' => fn (array $dados): string => "{$dados['sigla']}_controller_{$dados['nome']}",
        ];
    }
}
