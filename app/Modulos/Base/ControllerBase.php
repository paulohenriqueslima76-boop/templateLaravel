<?php

declare(strict_types=1);

namespace App\Modulos\Base;

use App\Http\Controllers\Controller;
use App\Modulos\Base\ModelBase;
use Illuminate\Database\Eloquent\Collection;

/**
 * Base dos controllers das tabelas do sistema (padrão {sigla}_controller_{nome}).
 * Operações comuns ficam aqui. Nenhuma está ligada a rotas: ao criar uma rota,
 * valide os dados e autorize o acesso no controller filho.
 *
 * Botões das telas de gerenciamento chamam uma função pública do controller que
 * recebe os registros selecionados (veja App\Actions\ExecutarBotao):
 *
 *     public function aprovar(Collection $registros): ?string
 */
abstract class ControllerBase extends Controller
{
    /**
     * @return class-string<ModelBase>
     */
    abstract public function model(): string;

    /**
     * @return Collection<int, ModelBase>
     */
    public function listar(): Collection
    {
        return $this->model()::query()->get();
    }

    public function buscar(int|string $id): ModelBase
    {
        return $this->model()::query()->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados): ModelBase
    {
        return $this->model()::query()->create($dados);
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function atualizar(int|string $id, array $dados): ModelBase
    {
        $registro = $this->buscar($id);
        $registro->update($dados);

        return $registro;
    }

    public function excluir(int|string $id): bool
    {
        return (bool) $this->buscar($id)->delete();
    }
}
