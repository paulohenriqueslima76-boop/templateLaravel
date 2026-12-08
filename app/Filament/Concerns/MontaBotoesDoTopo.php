<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Modulos\est\Models\est_model_formulario_botao;
use App\Modulos\est\Models\est_model_gerenciamento_botao;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Botões e grupos de botões configurados para uma tela ou formulário.
 */
trait MontaBotoesDoTopo
{
    /**
     * Primeiro os botões soltos, depois os grupos; cada um na sua ordem.
     *
     * @param  Collection<int, est_model_gerenciamento_botao|est_model_formulario_botao>  $botoes
     * @param  Collection<int, covariant \App\Modulos\Base\ModelBase>  $grupos
     * @param  Closure(Action, est_model_gerenciamento_botao|est_model_formulario_botao): Action  $configurar
     * @return list<Action|ActionGroup>
     */
    protected function montarBotoes(Collection $botoes, Collection $grupos, Closure $configurar): array
    {
        $criar = fn (est_model_gerenciamento_botao|est_model_formulario_botao $botao): Action => $configurar(
            Action::make("botao_{$botao->id}")
                ->label($botao->titulo)
                ->icon($botao->icone)
                ->color(Color::hex($botao->cor)),
            $botao,
        );

        $menus = $grupos
            ->map(function ($grupo) use ($botoes, $criar): ?ActionGroup {
                $doGrupo = $botoes->where('grupo_botao_id', $grupo->id);

                return $doGrupo->isEmpty() ? null : ActionGroup::make($doGrupo->map($criar)->values()->all())
                    ->label($grupo->nome)
                    ->color(Color::hex($grupo->cor))
                    ->icon(Heroicon::ChevronDown)
                    ->iconPosition(IconPosition::After)
                    ->button();
            })
            ->filter();

        return [
            ...$botoes->whereNull('grupo_botao_id')->map($criar)->values()->all(),
            ...$menus->values()->all(),
        ];
    }
}
