<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\ExecutarBotao;
use App\Enums\TipoComponente;
use App\Exceptions\ExecucaoDeBotaoException;
use App\Filament\Concerns\MontaBotoesDoTopo;
use App\Filament\Concerns\PodeAbrirEmPopup;
use App\Filament\Forms\ComponenteDoFormulario;
use App\Models\est_model_formulario;
use App\Models\est_model_formulario_botao;
use App\Models\est_model_formulario_campo;
use App\Models\est_model_formulario_grupo_campo;
use App\Models\est_model_formulario_tab;
use App\Models\ModelBase;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * Formulário montado a partir de um registro de est_formulario, usado nos dois
 * painéis. Sem registro na URL, cadastra um novo.
 *
 * @property-read Schema $form
 */
class PaginaFormulario extends Page
{
    use HasPageShield, MontaBotoesDoTopo, PodeAbrirEmPopup;

    protected string $view = 'filament.pages.pagina-formulario';

    protected static ?string $slug = 'formulario';

    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public int $formularioId = 0;

    #[Locked]
    public ?string $registroId = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getRoutePath(Panel $panel): string
    {
        return '/formulario/{formulario}/{registro?}';
    }

    public function mount(int|string $formulario, ?string $registro = null): void
    {
        $this->formularioId = (int) $formulario;
        $this->registroId = $registro;

        abort_if($this->formulario === null || $this->formulario->gerenciamento->motivoIndisponivel() !== null, 404);
        abort_if($registro !== null && $this->registro() === null, 404);

        $this->preencher();
    }

    #[Computed]
    public function formulario(): ?est_model_formulario
    {
        return est_model_formulario::query()
            ->with([
                'gerenciamento.tabela',
                'componentes.campo.tabela', 'componentes.campo.tabelaLigacao', 'componentes.campo.campoLigacao.tabela', 'componentes.campo.componentes',
                'tabs', 'gruposDeCampo', 'botoes', 'grupos',
            ])
            ->find($this->formularioId);
    }

    public function getTitle(): string
    {
        return $this->formulario?->nome ?? 'Formulário';
    }

    /**
     * As tabelas do próprio sistema têm telas próprias, com as validações delas.
     */
    public function somenteLeitura(): bool
    {
        return $this->formulario->gerenciamento->tabela->padrao;
    }

    public function urlDoGerenciamento(): string
    {
        return PaginaGerenciamento::getUrl(array_filter(['gerenciamento' => $this->formulario->gerenciamento_id, 'popup' => (int) $this->emPopup]));
    }

    public function form(Schema $schema): Schema
    {
        $componentes = $this->componentesDisponiveis();
        $colunas = $this->formulario->quantidade_colunas;

        $foraDasTabs = $this->conteudo($componentes, null);
        $tabs = $this->formulario->tabs->map(fn (est_model_formulario_tab $tab): Tab => Tab::make($tab->nome)
            ->key("tab-{$tab->id}")
            ->columns($colunas)
            ->schema($this->conteudo($componentes, $tab->id)));

        return $schema
            ->statePath('data')
            ->disabled($this->somenteLeitura())
            ->components(array_values(array_filter([
                $foraDasTabs === [] ? null : Grid::make($colunas)->schema($foraDasTabs)->columnSpanFull(),
                $tabs->isEmpty() ? null : Tabs::make()->tabs($tabs->all())->columnSpanFull(),
            ])));
    }

    public function salvar(): void
    {
        abort_if($this->somenteLeitura(), 403);

        $dados = $this->form->getState();
        $existente = $this->registro();
        $registro = $existente ?? new ($this->formulario->gerenciamento->tabela->classeDoModel());
        $controlador = $this->formulario->controlador();
        $dados = $controlador?->antesDeSalvar($dados, $existente) ?? $dados;

        try {
            // As chaves vêm dos componentes configurados e do controller, não do navegador.
            $registro->forceFill($dados)->save();
        } catch (UniqueConstraintViolationException) {
            Notification::make()->danger()->title('Já existe um registro com um destes valores.')->send();

            return;
        }

        $controlador?->depoisDeSalvar($registro);

        Notification::make()->success()->title('Registro salvo.')->send();

        if ($this->registroId === null) {
            // No pop-up continua na mesma tela, agora editando o registro criado.
            if (! $this->emPopup) {
                $this->redirect(static::getUrl(['formulario' => $this->formularioId, 'registro' => $registro->getKey()]));

                return;
            }

            $this->registroId = (string) $registro->getKey();
        }

        $this->preencher();
    }

    protected function getHeaderActions(): array
    {
        return $this->montarBotoes($this->formulario->botoes, $this->formulario->grupos, $this->botao(...));
    }

    private function botao(Action $action, est_model_formulario_botao $botao): Action
    {
        return $action
            ->disabled(fn (): bool => $botao->motivoDeRecusa($this->registroId === null ? 0 : 1) !== null)
            ->action(function () use ($botao): void {
                try {
                    $mensagem = app(ExecutarBotao::class)->handle($botao, new EloquentCollection(array_filter([$this->registro()])));
                } catch (ExecucaoDeBotaoException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title($mensagem ?? "{$botao->titulo}: concluído.")->send();

                if ($this->registroId !== null && $this->registro() === null) {
                    $this->redirect($this->urlDoGerenciamento());

                    return;
                }

                // A função pode ter mudado o registro: mostra o que está no banco.
                $this->preencher();
            });
    }

    private function registro(): ?ModelBase
    {
        if ($this->registroId === null) {
            return null;
        }

        return $this->formulario->gerenciamento->tabela->classeDoModel()::query()->find($this->registroId);
    }

    /**
     * Só vai para o navegador o que o formulário mostra: nada de colunas sem
     * componente, invisíveis ou senhas.
     */
    private function preencher(): void
    {
        $registro = $this->registro();

        if ($registro === null) {
            $this->form->fill();

            return;
        }

        $colunas = $this->componentesDisponiveis()
            ->reject(fn (est_model_formulario_campo $item): bool => $item->campo->ehSenha() || $item->tipo === TipoComponente::Senha)
            ->map(fn (est_model_formulario_campo $item): string => $item->campo->coluna())
            ->all();

        $this->form->fill(Arr::only($registro->attributesToArray(), $colunas));
    }

    /**
     * Componentes visíveis cujo campo já existe como coluna no banco.
     *
     * @return Collection<int, est_model_formulario_campo>
     */
    private function componentesDisponiveis(): Collection
    {
        $model = new ($this->formulario->gerenciamento->tabela->classeDoModel());
        $existentes = $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable());

        return $this->formulario->componentes
            ->filter(fn (est_model_formulario_campo $item): bool => ! $item->invisivel && in_array($item->campo->coluna(), $existentes, true))
            ->toBase();
    }

    /**
     * O que vai dentro de uma tab page (ou fora delas, com `$tabId` nulo):
     * primeiro os componentes soltos, depois os grupos.
     *
     * @param  Collection<int, est_model_formulario_campo>  $componentes
     * @return list<Component>
     */
    private function conteudo(Collection $componentes, ?int $tabId): array
    {
        $soltos = $componentes
            ->whereNull('grupo_campo_id')
            ->where('tab_id', $tabId)
            ->map($this->componente(...));

        $grupos = $this->formulario->gruposDeCampo
            ->where('tab_id', $tabId)
            ->toBase()
            ->map(fn (est_model_formulario_grupo_campo $grupo): Section => Section::make($grupo->nome)
                ->key("grupo-{$grupo->id}")
                ->columns($this->formulario->quantidade_colunas)
                ->columnSpanFull()
                ->schema($componentes->where('grupo_campo_id', $grupo->id)->map($this->componente(...))->values()->all()));

        return [...$soltos->values()->all(), ...$grupos->values()->all()];
    }

    private function componente(est_model_formulario_campo $item): Field
    {
        return ComponenteDoFormulario::make($item, $this->registroId === null);
    }
}
