<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\ExecutarBotao;
use App\Enums\TipoCampo;
use App\Exceptions\ExecucaoDeBotaoException;
use App\Models\est_model_campo;
use App\Models\est_model_gerenciamento;
use App\Models\est_model_gerenciamento_botao;
use App\Models\est_model_gerenciamento_campo;
use App\Models\est_model_gerenciamento_grupo_botao;
use App\Models\est_model_modulo;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * Tela de data grid montada a partir de um registro de est_gerenciamento, usada
 * nos dois painéis. O cadastro vem do banco pai; os dados, do banco do contexto.
 */
class PaginaGerenciamento extends Page implements HasTable
{
    use HasPageShield, InteractsWithTable;

    protected string $view = 'filament.pages.pagina-gerenciamento';

    protected static ?string $slug = 'gerenciamento';

    #[Locked]
    public int $gerenciamentoId = 0;

    /**
     * Traduções das chaves estrangeiras da página atual, por campo.
     *
     * @var array<int, Collection<array-key, string>>
     */
    protected array $traducoes = [];

    public static function getRoutePath(Panel $panel): string
    {
        return '/gerenciamento/{gerenciamento}';
    }

    /**
     * Cada tela pronta entra no menu, dentro do módulo com a sigla da tabela.
     */
    public static function registerNavigationItems(): void
    {
        $modulos = est_model_modulo::query()->visiveisNoContexto()->pluck('nome', 'sigla');

        Filament::getCurrentOrDefaultPanel()->navigationItems(static::telasDoMenu()
            ->map(fn (est_model_gerenciamento $tela): NavigationItem => NavigationItem::make("gerenciamento-{$tela->id}")
                ->label($tela->titulo)
                ->group($modulos->get(mb_strtoupper($tela->tabela->sigla)))
                ->url(static::getUrl(['gerenciamento' => $tela->id]))
                ->isActiveWhen(fn (): bool => (string) request()->route('gerenciamento') === (string) $tela->id))
            ->all());
    }

    /**
     * Telas que o usuário pode abrir no contexto atual.
     *
     * @return Collection<int, est_model_gerenciamento>
     */
    public static function telasDoMenu(): Collection
    {
        if (! static::canAccess()) {
            return collect();
        }

        return est_model_gerenciamento::query()
            ->with('tabela')
            ->orderBy('titulo')
            ->get()
            ->filter(fn (est_model_gerenciamento $tela): bool => $tela->motivoIndisponivel() === null)
            ->values()
            ->toBase();
    }

    public function mount(int|string $gerenciamento): void
    {
        $this->gerenciamentoId = (int) $gerenciamento;

        abort_if($this->tela === null || $this->tela->motivoIndisponivel() !== null, 404);
    }

    #[Computed]
    public function tela(): ?est_model_gerenciamento
    {
        return est_model_gerenciamento::query()
            ->with(['tabela', 'campos.campo.tabela', 'campos.campo.tabelaLigacao', 'campos.campo.campoLigacao.tabela', 'botoes', 'grupos'])
            ->find($this->gerenciamentoId);
    }

    public function getTitle(): string
    {
        return $this->tela?->titulo ?? 'Gerenciamento';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => $this->tela->tabela->classeDoModel()::query())
            ->columns($this->colunas())
            ->selectable()
            ->headerActions($this->botoesDoTopo())
            ->emptyStateHeading('Nenhum registro');
    }

    /**
     * @return list<Column>
     */
    private function colunas(): array
    {
        $model = new ($this->tela->tabela->classeDoModel());
        $existentes = $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable());

        // Sem campos configurados, a tela mostra pelo menos o id.
        if ($this->tela->campos->isEmpty()) {
            return [TextColumn::make($model->getKeyName())->label('ID')->sortable()];
        }

        return $this->tela->campos
            ->map(fn (est_model_gerenciamento_campo $item): Column => $this->coluna($item->campo, $existentes))
            ->all();
    }

    /**
     * @param  list<string>  $existentes  Colunas que a tabela tem no banco.
     */
    private function coluna(est_model_campo $campo, array $existentes): Column
    {
        $nome = $campo->coluna();
        $existe = in_array($nome, $existentes, true);

        if ($campo->tipo === TipoCampo::Boolean) {
            return IconColumn::make($nome)->label($campo->titulo)->boolean()->sortable($existe);
        }

        $coluna = TextColumn::make($nome)
            ->label($campo->titulo)
            ->sortable($existe)
            ->placeholder('—');

        if ($campo->tabela_ligacao_id !== null) {
            return $coluna->formatStateUsing(fn (mixed $state): string => $this->traduzir($campo, $state));
        }

        return match ($campo->tipo) {
            TipoCampo::Date => $coluna->date('d/m/Y'),
            TipoCampo::DateTime, TipoCampo::DateTimeTz, TipoCampo::Timestamp, TipoCampo::TimestampTz => $coluna->dateTime('d/m/Y H:i'),
            TipoCampo::String, TipoCampo::Char, TipoCampo::TinyText, TipoCampo::Text, TipoCampo::MediumText, TipoCampo::LongText => $coluna->searchable($existe)->limit(60),
            default => $coluna,
        };
    }

    /**
     * Mostra a tradução do registro ligado no lugar do valor da chave estrangeira.
     */
    private function traduzir(est_model_campo $campo, mixed $valor): string
    {
        $this->traducoes[$campo->id] ??= $this->buscarTraducoes($campo);

        return $this->traducoes[$campo->id]->get($valor, (string) $valor);
    }

    /**
     * Uma consulta por coluna, com todos os valores da página.
     *
     * @return Collection<array-key, string>
     */
    private function buscarTraducoes(est_model_campo $campo): Collection
    {
        $classe = $campo->tabelaLigacao->classeDoModel();

        if (! class_exists($classe)) {
            return collect();
        }

        $chave = $campo->campoLigacao?->coluna() ?? (new $classe)->getKeyName();
        $valores = collect($this->getTableRecords()->all())->pluck($campo->coluna())->filter()->unique()->values();

        return $classe::query()
            ->whereIn($chave, $valores)
            ->get()
            ->toBase()
            ->mapWithKeys(fn ($registro): array => [$registro->getAttribute($chave) => $registro->traducao()]);
    }

    /**
     * Primeiro os botões soltos, depois os grupos; cada um na sua ordem.
     *
     * @return list<Action|ActionGroup>
     */
    private function botoesDoTopo(): array
    {
        $botoes = $this->tela->botoes;

        $grupos = $this->tela->grupos
            ->map(function (est_model_gerenciamento_grupo_botao $grupo) use ($botoes): ?ActionGroup {
                $doGrupo = $botoes->where('grupo_botao_id', $grupo->id);

                return $doGrupo->isEmpty() ? null : ActionGroup::make($doGrupo->map($this->botao(...))->values()->all())
                    ->label($grupo->nome)
                    ->color(Color::hex($grupo->cor))
                    ->icon(Heroicon::ChevronDown)
                    ->iconPosition(IconPosition::After)
                    ->button();
            })
            ->filter();

        return [
            ...$botoes->whereNull('grupo_botao_id')->map($this->botao(...))->values()->all(),
            ...$grupos->values()->all(),
        ];
    }

    private function botao(est_model_gerenciamento_botao $botao): Action
    {
        return Action::make("botao_{$botao->id}")
            ->label($botao->titulo)
            ->icon($botao->icone)
            ->color(Color::hex($botao->cor))
            ->accessSelectedRecords()
            ->deselectRecordsAfterCompletion()
            ->extraAttributes($this->atributosDeSelecao($botao))
            ->action(function (Action $action, EloquentCollection $selectedRecords) use ($botao): void {
                try {
                    $mensagem = app(ExecutarBotao::class)->handle($botao, $selectedRecords);
                } catch (ExecucaoDeBotaoException $exception) {
                    Notification::make()->danger()->title($exception->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title($mensagem ?? "{$botao->titulo}: concluído.")->send();
            });
    }

    /**
     * A seleção só existe no navegador, então o botão é habilitado por Alpine.
     * A mesma regra é conferida no servidor por ExecutarBotao.
     *
     * @return array<string, string>
     */
    private function atributosDeSelecao(est_model_gerenciamento_botao $botao): array
    {
        $condicoes = array_filter([
            $botao->obrigatorio_selecao ? 'getSelectedRecordsCount() === 0' : null,
            $botao->multiplo ? null : 'getSelectedRecordsCount() > 1',
        ]);

        return $condicoes === [] ? [] : ['x-bind:disabled' => implode(' || ', $condicoes)];
    }
}
