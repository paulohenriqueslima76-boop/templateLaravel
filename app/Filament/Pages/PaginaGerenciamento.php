<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\ExecutarBotao;
use App\Enums\TipoCampo;
use App\Exceptions\ExecucaoDeBotaoException;
use App\Filament\Concerns\MontaBotoesDoTopo;
use App\Modulos\Base\ModelBase;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_gerenciamento;
use App\Modulos\est\Models\est_model_gerenciamento_botao;
use App\Modulos\est\Models\est_model_gerenciamento_campo;
use App\Modulos\est\Models\est_model_gerenciamento_filtro;
use App\Modulos\est\Models\est_model_gerenciamento_icone;
use App\Modulos\est\Models\est_model_modulo;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TextInput;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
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
    use HasPageShield, InteractsWithTable, MontaBotoesDoTopo;

    protected string $view = 'filament.pages.pagina-gerenciamento';

    protected static ?string $slug = 'gerenciamento';

    #[Locked]
    public int $gerenciamentoId = 0;

    /**
     * Chave do único registro a mostrar, quando a tela é aberta pela seta de uma
     * chave estrangeira.
     */
    #[Locked]
    public ?string $registroFiltrado = null;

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
     * Cada ícone de uma tela pronta entra no menu, dentro do módulo escolhido,
     * menos quando ele abre um cadastro que já está no menu desse módulo.
     * O item fica sem desenho porque o Filament não permite ícone no grupo (o
     * módulo) e nos itens ao mesmo tempo: o desenho aparece na página do módulo.
     */
    public static function registerNavigationItems(): void
    {
        Filament::getCurrentOrDefaultPanel()->navigationItems(static::iconesDoMenu()
            ->reject(function (est_model_gerenciamento_icone $icone): bool {
                $cadastro = static::cadastroDoIcone($icone);

                return $cadastro !== null
                    && in_array($cadastro, PaginaModulo::cadastros(Filament::getCurrentOrDefaultPanel()), true)
                    && $cadastro::siglaDoModulo() === $icone->modulo->sigla;
            })
            ->map(fn (est_model_gerenciamento_icone $icone): NavigationItem => NavigationItem::make("icone-{$icone->id}")
                ->label($icone->nome)
                ->group($icone->modulo->nome)
                ->url(static::urlDoIcone($icone))
                ->isActiveWhen(fn (): bool => (string) request()->route('gerenciamento') === (string) $icone->gerenciamento_id))
            ->all());
    }

    /**
     * Tabelas do sistema que têm cadastro próprio no Filament são abertas por
     * ele, que permite criar e editar; as demais, pela tela do gerenciamento.
     */
    public static function urlDoIcone(est_model_gerenciamento_icone $icone): string
    {
        $cadastro = static::cadastroDoIcone($icone);

        return $cadastro === null
            ? static::getUrl(['gerenciamento' => $icone->gerenciamento_id])
            : $cadastro::getUrl();
    }

    /**
     * @return class-string<resource>|null
     */
    private static function cadastroDoIcone(est_model_gerenciamento_icone $icone): ?string
    {
        $tabela = $icone->gerenciamento->tabela;

        return $tabela->padrao ? Filament::getModelResource($tabela->classeDoModel()) : null;
    }

    /**
     * Ícones que o usuário pode abrir no contexto atual.
     *
     * @return Collection<int, est_model_gerenciamento_icone>
     */
    public static function iconesDoMenu(): Collection
    {
        if (! static::canAccess()) {
            return collect();
        }

        return est_model_gerenciamento_icone::query()
            ->with(['modulo', 'gerenciamento.tabela'])
            ->whereIn('modulo_id', est_model_modulo::query()->visiveisNoContexto()->select('id'))
            ->orderBy('id')
            ->get()
            ->filter(fn (est_model_gerenciamento_icone $icone): bool => $icone->gerenciamento->motivoIndisponivel() === null)
            ->filter(fn (est_model_gerenciamento_icone $icone): bool => $icone->gerenciamento->tabela->permite('viewAny'))
            // Sem permissão no cadastro, o ícone dele não aparece.
            ->filter(function (est_model_gerenciamento_icone $icone): bool {
                $cadastro = static::cadastroDoIcone($icone);

                return $cadastro === null || $cadastro::canAccess();
            })
            ->values()
            ->toBase();
    }

    public function mount(int|string $gerenciamento): void
    {
        $this->gerenciamentoId = (int) $gerenciamento;
        $this->registroFiltrado = request()->query('registro') === null ? null : (string) request()->query('registro');

        abort_if($this->tela === null || $this->tela->motivoIndisponivel() !== null, 404);
        abort_unless($this->tela->tabela->permite('viewAny'), 403);
    }

    #[Computed]
    public function tela(): ?est_model_gerenciamento
    {
        return est_model_gerenciamento::query()
            ->with([
                'tabela',
                'campos.campo.tabela', 'campos.campo.tabelaLigacao', 'campos.campo.campoLigacao.tabela', 'campos.campo.componentes',
                'filtros.campo.tabela', 'filtros.campo.tabelaLigacao', 'filtros.campo.campoLigacao.tabela', 'filtros.campo.componentes',
                'botoes', 'grupos',
            ])
            ->find($this->gerenciamentoId);
    }

    public function getTitle(): string
    {
        return $this->tela?->titulo ?? 'Gerenciamento';
    }

    public function mostrarTodos(): void
    {
        $this->registroFiltrado = null;
        $this->resetPage();
    }

    public function table(Table $table): Table
    {
        $model = new ($this->tela->tabela->classeDoModel());
        $existentes = $model->getConnection()->getSchemaBuilder()->getColumnListing($model->getTable());

        return $table
            ->query(fn (): Builder => $this->consulta())
            ->columns($this->colunas($model->getKeyName(), $existentes))
            ->filters($this->filtros($existentes))
            ->selectable()
            ->headerActions($this->montarBotoes($this->tela->botoes, $this->tela->grupos, $this->botao(...)))
            ->emptyStateHeading('Nenhum registro');
    }

    /**
     * @return Builder<ModelBase>
     */
    private function consulta(): Builder
    {
        $consulta = $this->tela->tabela->classeDoModel()::query()
            ->when($this->registroFiltrado !== null, fn (Builder $query): Builder => $query->whereKey($this->registroFiltrado));

        return $this->tela->controlador()?->consulta($consulta) ?? $consulta;
    }

    /**
     * @param  list<string>  $existentes  Colunas que a tabela tem no banco.
     * @return list<Column>
     */
    private function colunas(string $chave, array $existentes): array
    {
        // Sem campos configurados, a tela mostra pelo menos o id.
        if ($this->tela->campos->isEmpty()) {
            return [TextColumn::make($chave)->label('ID')->sortable()];
        }

        return $this->tela->campos
            ->map(fn (est_model_gerenciamento_campo $item): Column => $this->coluna($item, in_array($item->campo->coluna(), $existentes, true)))
            ->all();
    }

    private function coluna(est_model_gerenciamento_campo $item, bool $existe): Column
    {
        $campo = $item->campo;
        $nome = $campo->coluna();
        $ordenavel = $existe && $item->ordenavel;
        $pesquisavel = $existe && $item->pesquisavel;

        // Senha: nem exibida, nem pesquisável, nem ordenável.
        if ($campo->ehSenha()) {
            return TextColumn::make($nome)->label($campo->titulo)->placeholder('—')->formatStateUsing(fn (): string => '••••••');
        }

        if ($campo->tipo === TipoCampo::Boolean) {
            return IconColumn::make($nome)->label($campo->titulo)->boolean()->sortable($ordenavel);
        }

        $coluna = TextColumn::make($nome)->label($campo->titulo)->placeholder('—');

        if ($campo->tabela_ligacao_id !== null) {
            return $this->colunaLigada($coluna, $campo, $ordenavel, $pesquisavel);
        }

        $coluna->sortable($ordenavel)->searchable($pesquisavel);

        return match ($campo->tipo) {
            TipoCampo::Date => $coluna->date('d/m/Y'),
            TipoCampo::DateTime, TipoCampo::DateTimeTz, TipoCampo::Timestamp, TipoCampo::TimestampTz => $coluna->dateTime('d/m/Y H:i'),
            TipoCampo::String, TipoCampo::Char, TipoCampo::TinyText, TipoCampo::Text, TipoCampo::MediumText, TipoCampo::LongText => $coluna->limit(60),
            default => $coluna,
        };
    }

    /**
     * Uma chave estrangeira mostra, pesquisa e ordena pela tradução do registro
     * ligado, e não pelo valor guardado.
     */
    private function colunaLigada(TextColumn $coluna, est_model_campo $campo, bool $ordenavel, bool $pesquisavel): TextColumn
    {
        $nome = $campo->coluna();

        return $coluna
            ->formatStateUsing(fn (mixed $state): string => $this->traduzir($campo, $state))
            ->searchable($pesquisavel && $campo->modelLigado() !== null, query: fn (Builder $query, string $search): Builder => $query->whereIn(
                $nome,
                $campo->ligadosComTexto($search)->select($campo->chaveDeLigacao()),
            ))
            ->sortable($ordenavel, query: function (Builder $query, string $direction) use ($campo, $nome): Builder {
                $classe = $campo->modelLigado();
                $traducao = $classe === null ? null : ($campo->colunasDaTraducaoLigada()[0] ?? null);
                $ligada = $traducao === null ? null : (new $classe)->getTable();

                // Numa ligação com a própria tabela a subconsulta ficaria ambígua.
                if ($ligada === null || $ligada === $query->getModel()->getTable()) {
                    return $query->orderBy($nome, $direction);
                }

                return $query->orderBy(
                    $classe::query()->select($traducao)->whereColumn("{$ligada}.{$campo->chaveDeLigacao()}", "{$query->getModel()->getTable()}.{$nome}")->limit(1),
                    $direction,
                );
            });
    }

    /**
     * Mostra a tradução do registro ligado, com uma consulta por coluna para
     * todos os valores da página.
     */
    private function traduzir(est_model_campo $campo, mixed $valor): string
    {
        $this->traducoes[$campo->id] ??= $campo->traducoesDe(
            collect($this->getTableRecords()->all())->pluck($campo->coluna())->filter()->unique()->values(),
        );

        return $this->traducoes[$campo->id]->get($valor, (string) $valor);
    }

    /**
     * @param  list<string>  $existentes
     * @return list<BaseFilter>
     */
    private function filtros(array $existentes): array
    {
        return $this->tela->filtros
            ->filter(fn (est_model_gerenciamento_filtro $item): bool => ! $item->campo->ehSenha() && in_array($item->campo->coluna(), $existentes, true))
            ->map(fn (est_model_gerenciamento_filtro $item): BaseFilter => $this->filtro($item->campo))
            ->values()
            ->all();
    }

    /**
     * O controle do filtro segue o tipo do campo.
     */
    private function filtro(est_model_campo $campo): BaseFilter
    {
        $nome = "campo_{$campo->id}";
        $coluna = $campo->coluna();

        if ($campo->tabela_ligacao_id !== null) {
            return SelectFilter::make($nome)
                ->label($campo->titulo)
                ->attribute($coluna)
                ->multiple()
                ->searchable()
                ->options(fn (): array => $campo->opcoesDeLigacao())
                ->getSearchResultsUsing(fn (string $search): array => $campo->opcoesDeLigacao($search))
                ->getOptionLabelsUsing(fn (array $values): array => $campo->traducoesDe($values)->all());
        }

        return match ($campo->tipo) {
            TipoCampo::Boolean => TernaryFilter::make($nome)->label($campo->titulo)->attribute($coluna),
            TipoCampo::Date, TipoCampo::DateTime, TipoCampo::DateTimeTz, TipoCampo::Timestamp, TipoCampo::TimestampTz => $this->filtroDeFaixa(
                $campo,
                fn (string $parte, string $rotulo): DatePicker => DatePicker::make($parte)->label($rotulo),
                fn (Builder $query, string $operador, string $valor): Builder => $query->whereDate($coluna, $operador, $valor),
            ),
            TipoCampo::Integer, TipoCampo::TinyInteger, TipoCampo::SmallInteger, TipoCampo::MediumInteger, TipoCampo::BigInteger,
            TipoCampo::UnsignedInteger, TipoCampo::UnsignedTinyInteger, TipoCampo::UnsignedSmallInteger, TipoCampo::UnsignedMediumInteger,
            TipoCampo::UnsignedBigInteger, TipoCampo::Decimal, TipoCampo::Float, TipoCampo::Double, TipoCampo::Year => $this->filtroDeFaixa(
                $campo,
                fn (string $parte, string $rotulo): TextInput => TextInput::make($parte)->label($rotulo)->numeric(),
                fn (Builder $query, string $operador, string $valor): Builder => $query->where($coluna, $operador, $valor),
            ),
            default => Filter::make($nome)
                ->schema([TextInput::make('contem')->label($campo->titulo)])
                ->query(fn (Builder $query, array $data): Builder => $query->when(
                    filled($data['contem'] ?? null),
                    fn (Builder $query): Builder => $query->where($coluna, 'like', "%{$data['contem']}%"),
                ))
                ->indicateUsing(fn (array $data): ?string => filled($data['contem'] ?? null) ? "{$campo->titulo}: {$data['contem']}" : null),
        };
    }

    /**
     * Filtro "de / até", para datas e números.
     *
     * @param  Closure(string, string): Field  $controle
     * @param  Closure(Builder, string, string): Builder  $restringir
     */
    private function filtroDeFaixa(est_model_campo $campo, Closure $controle, Closure $restringir): Filter
    {
        return Filter::make("campo_{$campo->id}")
            ->schema([
                $controle('de', "{$campo->titulo}: de"),
                $controle('ate', "{$campo->titulo}: até"),
            ])
            ->query(function (Builder $query, array $data) use ($restringir): Builder {
                foreach (['de' => '>=', 'ate' => '<='] as $parte => $operador) {
                    if (filled($data[$parte] ?? null)) {
                        $restringir($query, $operador, (string) $data[$parte]);
                    }
                }

                return $query;
            })
            ->indicateUsing(fn (array $data): array => array_values(array_filter([
                filled($data['de'] ?? null) ? "{$campo->titulo} de {$data['de']}" : null,
                filled($data['ate'] ?? null) ? "{$campo->titulo} até {$data['ate']}" : null,
            ])));
    }

    private function botao(Action $action, est_model_gerenciamento_botao $botao): Action
    {
        $action
            ->accessSelectedRecords()
            ->extraAttributes($this->atributosDeSelecao($botao));

        if ($botao->formulario_id !== null) {
            return $this->botaoDeFormulario($action, $botao);
        }

        return $action
            ->deselectRecordsAfterCompletion()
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
     * Abre o formulário em outra janela: com seleção obrigatória, o registro
     * marcado; sem ela, em branco para um registro novo.
     */
    private function botaoDeFormulario(Action $action, est_model_gerenciamento_botao $botao): Action
    {
        return $action->action(function (EloquentCollection $selectedRecords) use ($botao): void {
            if (($motivo = $botao->motivoDeRecusa($selectedRecords->count())) !== null) {
                Notification::make()->danger()->title($motivo)->send();

                return;
            }

            $this->dispatch('abrir-janela', url: PaginaFormulario::getUrl(array_filter([
                'formulario' => $botao->formulario_id,
                'registro' => $botao->obrigatorio_selecao ? $selectedRecords->first()?->getKey() : null,
            ])));
        });
    }

    /**
     * A seleção só existe no navegador, então o botão é habilitado por Alpine.
     * A mesma regra é conferida no servidor.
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
