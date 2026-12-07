<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Concerns\PertenceAoModulo;
use App\Models\est_model_gerenciamento_icone;
use App\Models\est_model_modulo;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Collection;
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
     * Cada módulo vira um grupo do menu. O item "Visão geral" abre a página do
     * módulo, onde ficam os ícones; ele também mantém visível o grupo de um módulo
     * sem telas, que o Filament esconderia.
     */
    public static function registerNavigationItems(): void
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $modulos = est_model_modulo::query()->visiveisNoContexto()->orderBy('id')->get();
        $siglasComCadastros = static::siglasComCadastros($panel);
        $modulosComIcones = PaginaGerenciamento::iconesDoMenu()->pluck('modulo_id')->all();

        $panel->navigationGroups($modulos
            ->map(fn (est_model_modulo $modulo): NavigationGroup => NavigationGroup::make($modulo->nome)
                ->icon($modulo->icone)
                // Atributos do menu não são escapados: `cor` é validada como hexadecimal no formulário.
                ->extraSidebarAttributes(['class' => 'modulo-grupo', 'style' => '--modulo-cor: '.e($modulo->cor)]))
            ->all());

        $panel->navigationItems($modulos
            ->filter(fn (est_model_modulo $modulo): bool => in_array($modulo->id, $modulosComIcones, true)
                || ! in_array($modulo->sigla, $siglasComCadastros, true))
            ->map(fn (est_model_modulo $modulo): NavigationItem => NavigationItem::make("modulo-{$modulo->id}")
                ->label('Visão geral')
                ->group($modulo->nome)
                ->sort(-1000)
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
     * Ícones deste módulo.
     *
     * @return Collection<int, est_model_gerenciamento_icone>
     */
    #[Computed]
    public function icones(): Collection
    {
        return PaginaGerenciamento::iconesDoMenu()->where('modulo_id', $this->modulo->id)->values();
    }

    /**
     * Módulos com resources ou páginas próprios no menu.
     *
     * @return list<string>
     */
    private static function siglasComCadastros(Panel $panel): array
    {
        return collect([...$panel->getResources(), ...$panel->getPages()])
            ->filter(fn (string $classe): bool => in_array(PertenceAoModulo::class, class_uses_recursive($classe), true))
            ->map(fn (string $classe): string => $classe::siglaDoModulo())
            ->values()
            ->all();
    }
}
