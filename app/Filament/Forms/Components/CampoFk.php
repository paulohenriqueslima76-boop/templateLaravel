<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\Filament\Actions\PopupDeTela;
use App\Filament\Forms\SelecionarRegistroLigado;
use App\Filament\Pages\PaginaGerenciamento;
use App\Models\est_model_campo;
use App\Models\est_model_gerenciamento;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Concerns\HasAffixes;
use Filament\Forms\Components\Contracts\HasAffixes as HasAffixesContract;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TableSelect;
use Filament\Support\Icons\Heroicon;

/**
 * Chave estrangeira: guarda o valor da ligação e mostra a tradução do registro.
 * Vazio, a lupa abre a lista para escolher; preenchido, a seta abre o
 * gerenciamento filtrado no registro e o X limpa a escolha.
 */
class CampoFk extends Field implements HasAffixesContract
{
    use HasAffixes;

    protected string $view = 'filament.forms.campo-fk';

    protected est_model_campo $campoLigado;

    protected bool $apenasConsulta = false;

    public function ligacao(est_model_campo $campo): static
    {
        $this->campoLigado = $campo;

        return $this;
    }

    /**
     * Mostra o valor e permite navegar até ele, sem trocar.
     */
    public function apenasConsulta(bool $condicao = true): static
    {
        $this->apenasConsulta = $condicao;

        return $this->dehydrated(! $condicao);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->rule(fn (CampoFk $component): Closure => function (string $attribute, mixed $value, Closure $fail) use ($component): void {
            if ($component->campoLigado->traducoesDe([$value])->isEmpty()) {
                $fail('O registro selecionado não existe.');
            }
        });

        $this->suffixActions([
            PopupDeTela::configurar(Action::make('irParaRegistro'), fn (CampoFk $component): ?string => $component->urlDoGerenciamento())
                ->label('Abrir no gerenciamento')
                ->icon(Heroicon::ArrowUp)
                ->visible(fn (CampoFk $component): bool => filled($component->getState()))
                ->disabled(fn (CampoFk $component): bool => $component->urlDoGerenciamento() === null)
                ->tooltip(fn (CampoFk $component): string => $component->urlDoGerenciamento() === null
                    ? 'Não há gerenciamento disponível para a tabela ligada.'
                    : 'Abrir no gerenciamento')
                ->modalHeading(fn (CampoFk $component): string => "{$component->getLabel()}: {$component->getTraducao()}"),

            Action::make('limpar')
                ->label('Limpar')
                ->icon(Heroicon::XMark)
                ->visible(fn (CampoFk $component): bool => $component->podeAlterar() && filled($component->getState()))
                ->action(fn (CampoFk $component) => $component->state(null)),

            Action::make('buscar')
                ->label('Selecionar registro')
                ->icon(Heroicon::MagnifyingGlass)
                ->visible(fn (CampoFk $component): bool => $component->podeAlterar() && blank($component->getState()) && $component->campoLigado->modelLigado() !== null)
                ->modalHeading(fn (CampoFk $component): string => "Selecionar: {$component->getLabel()}")
                ->modalSubmitActionLabel('Selecionar')
                ->schema(fn (CampoFk $component): array => [
                    TableSelect::make('registro')
                        ->hiddenLabel()
                        ->required()
                        ->tableConfiguration(SelecionarRegistroLigado::class)
                        ->tableArguments(['campo' => $component->campoLigado->id]),
                ])
                ->action(function (array $data, CampoFk $component): void {
                    // A tabela devolve a chave primária; a ligação pode usar outra coluna.
                    $registro = $component->campoLigado->modelLigado()::query()->find($data['registro']);

                    $component->state($registro?->getAttribute($component->campoLigado->chaveDeLigacao()));
                }),
        ]);
    }

    public function podeAlterar(): bool
    {
        return ! $this->apenasConsulta && ! $this->isDisabled();
    }

    public function getTraducao(): ?string
    {
        $valor = $this->getState();

        return blank($valor) ? null : $this->campoLigado->traducoesDe([$valor])->first() ?? (string) $valor;
    }

    /**
     * Primeiro gerenciamento da tabela ligada, filtrado no registro escolhido.
     */
    public function urlDoGerenciamento(): ?string
    {
        $classe = $this->campoLigado->modelLigado();

        if ($classe === null || blank($this->getState()) || ! PaginaGerenciamento::canAccess()) {
            return null;
        }

        $tela = est_model_gerenciamento::query()
            ->with('tabela')
            ->where('tabela_id', $this->campoLigado->tabela_ligacao_id)
            ->orderBy('id')
            ->get()
            ->first(fn (est_model_gerenciamento $tela): bool => $tela->motivoIndisponivel() === null);
        $chave = $classe::query()->where($this->campoLigado->chaveDeLigacao(), $this->getState())->value((new $classe)->getKeyName());

        return $tela === null || $chave === null
            ? null
            : PaginaGerenciamento::getUrl(['gerenciamento' => $tela->id, 'registro' => $chave, 'popup' => 1]);
    }
}
