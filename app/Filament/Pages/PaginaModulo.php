<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Concerns\PertenceAoModulo;
use App\Models\est_model_gerenciamento;
use App\Models\est_model_modulo;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Filament\Panel;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * Página inicial de um módulo, usada nos dois painéis. É ela que monta o menu
 * lateral a partir da tabela `est_modulo` do banco pai.
 */
class PaginaModulo extends Page
{
    protected string $view = 'filament.pages.pagina-modulo';

    protected static ?string $slug = 'modulo';

    #[Locked]
    public string $sigla = '';

    public static function getRoutePath(Panel $panel): string
    {
        return '/modulo/{sigla}';
    }

    /**
     * Cada módulo vira um grupo do menu. Um grupo sem itens não aparece no
     * Filament, então módulos ainda sem telas ganham o item "Visão geral".
     */
    public static function registerNavigationItems(): void
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $modulos = est_model_modulo::query()->visiveisNoContexto()->orderBy('id')->get();
        $siglasComTelas = static::siglasComTelas($panel);

        $panel->navigationGroups($modulos
            ->map(fn (est_model_modulo $modulo): NavigationGroup => NavigationGroup::make($modulo->nome)
                ->icon($modulo->icone)
                // Atributos do menu não são escapados: `cor` é validada como hexadecimal no formulário.
                ->extraSidebarAttributes(['class' => 'modulo-grupo', 'style' => '--modulo-cor: '.e($modulo->cor)]))
            ->all());

        $panel->navigationItems($modulos
            ->reject(fn (est_model_modulo $modulo): bool => in_array($modulo->sigla, $siglasComTelas, true))
            ->map(fn (est_model_modulo $modulo): NavigationItem => NavigationItem::make("modulo-{$modulo->id}")
                ->label('Visão geral')
                ->group($modulo->nome)
                ->url(static::getUrl(['sigla' => $modulo->sigla]))
                ->isActiveWhen(fn (): bool => request()->route('sigla') === $modulo->sigla))
            ->all());
    }

    public function mount(string $sigla): void
    {
        $this->sigla = $sigla;

        abort_if($this->modulo === null, 404);
    }

    #[Computed]
    public function modulo(): ?est_model_modulo
    {
        return est_model_modulo::query()->visiveisNoContexto()->where('sigla', $this->sigla)->first();
    }

    public function getTitle(): string
    {
        return $this->modulo?->nome ?? 'Módulo';
    }

    /**
     * @return list<string>
     */
    private static function siglasComTelas(Panel $panel): array
    {
        $deResourcesEPaginas = collect([...$panel->getResources(), ...$panel->getPages()])
            ->filter(fn (string $classe): bool => in_array(PertenceAoModulo::class, class_uses_recursive($classe), true))
            ->map(fn (string $classe): string => $classe::siglaDoModulo());

        $deGerenciamentos = PaginaGerenciamento::telasDoMenu()
            ->map(fn (est_model_gerenciamento $tela): string => mb_strtoupper($tela->tabela->sigla));

        return $deResourcesEPaginas->concat($deGerenciamentos)->values()->all();
    }
}
