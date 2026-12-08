<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Destino;
use App\Exceptions\GeracaoDeArquivosException;
use App\Modulos\Base\ModelBase;
use App\Modulos\Base\PastaDoModulo;
use App\Modulos\est\Models\est_model_campo;
use App\Modulos\est\Models\est_model_tabela;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Gera o model, o controller, a policy e a migration de uma tabela cadastrada.
 *
 * Os nomes viram código PHP, por isso são todos validados aqui, mesmo já tendo
 * passado pelo formulário.
 */
class GerarArquivosDaTabela
{
    public const REGRA_SIGLA = '/\A[a-z][a-z0-9]{0,9}\z/';

    public const REGRA_NOME = '/\A[a-z][a-z0-9]*(_[a-z0-9]+)*\z/';

    /** Exige ao menos um "_", o que impede palavras reservadas e nomes como "User". */
    public const REGRA_CLASSE = '/\A[a-z][a-z0-9]*(_[a-z0-9]+)+\z/';

    public const REGRA_NOME_FISICO = '/\A[A-Z][A-Z0-9_]*\z/';

    /**
     * Arquivos existentes só são reescritos com $sobrescrever.
     *
     * @return array{criados: list<string>, mantidos: list<string>}
     *
     * @throws GeracaoDeArquivosException
     */
    public function handle(est_model_tabela $tabela, bool $sobrescrever = false): array
    {
        $campos = $tabela->campos()->with(['tabelaLigacao', 'campoLigacao'])->orderBy('id')->get();

        $this->validar($tabela, $campos);

        $arquivos = [
            PastaDoModulo::arquivo($tabela->sigla, 'Models', $tabela->model) => $this->model($tabela, $campos),
            PastaDoModulo::arquivo($tabela->sigla, 'Controllers', $tabela->controller) => $this->controller($tabela),
        ];

        if (($assunto = SincronizarPermissoes::assunto($tabela)) !== null) {
            $arquivos[PastaDoModulo::arquivo($tabela->sigla, 'Policies', "{$tabela->model}Policy")] = $this->policy($tabela, $assunto);
        }

        $migration = $this->migration($tabela, $campos);
        $nomeDaMigration = $this->nomeDaMigration($tabela);

        foreach ($this->pastasDeMigration($tabela->destino) as $pasta) {
            $caminho = $this->migrationExistente($pasta, $tabela) ?? "{$pasta}/{$nomeDaMigration}";
            $arquivos[$caminho] = $migration;
        }

        $resultado = ['criados' => [], 'mantidos' => []];

        foreach ($arquivos as $caminho => $conteudo) {
            $relativo = Str::after($caminho, base_path().'/');

            if (File::exists($caminho) && ! $sobrescrever) {
                $resultado['mantidos'][] = $relativo;

                continue;
            }

            File::ensureDirectoryExists(dirname($caminho));
            File::put($caminho, $conteudo);
            $resultado['criados'][] = $relativo;
        }

        return $resultado;
    }

    /**
     * @param  Collection<int, est_model_campo>  $campos
     */
    private function validar(est_model_tabela $tabela, Collection $campos): void
    {
        if (app()->isProduction()) {
            throw new GeracaoDeArquivosException('Os arquivos só podem ser gerados em ambiente de desenvolvimento.');
        }

        if ($tabela->padrao) {
            throw new GeracaoDeArquivosException('Os arquivos das tabelas do sistema já existem e não são gerados por aqui.');
        }

        $this->exigirSigla($tabela->sigla);
        $this->exigir(self::REGRA_NOME, $tabela->nome, 'Nome');
        $this->exigir(self::REGRA_CLASSE, $tabela->model, 'Model');
        $this->exigir(self::REGRA_CLASSE, $tabela->controller, 'Controller');

        foreach ($campos as $campo) {
            $this->exigir(self::REGRA_NOME_FISICO, $campo->nome_fisico, 'Nome físico');

            if (in_array($campo->nome_fisico, est_model_campo::NOMES_RESERVADOS, true)) {
                throw new GeracaoDeArquivosException("O campo {$campo->nome_fisico} já é criado automaticamente.");
            }

            if ($campo->tabelaLigacao !== null) {
                $this->validarReferencia($tabela, $campo->tabelaLigacao);
                $this->validarCampoDeLigacao($tabela, $campo);
            }
        }

        $jaGerada = collect($this->pastasDeMigration($tabela->destino))
            ->contains(fn (string $pasta): bool => $this->migrationExistente($pasta, $tabela) !== null);

        if (! $jaGerada && Schema::hasTable($tabela->nomeFisico())) {
            throw new GeracaoDeArquivosException("Já existe no banco uma tabela chamada {$tabela->nomeFisico()}.");
        }
    }

    /**
     * A tabela referenciada precisa ser criada antes, em todos os bancos onde
     * esta for criada.
     */
    private function validarReferencia(est_model_tabela $tabela, est_model_tabela $referencia): void
    {
        if ($referencia->is($tabela)) {
            return;
        }

        $this->exigirSigla($referencia->sigla);
        $this->exigir(self::REGRA_NOME, $referencia->nome, 'Nome');
        $this->exigir(self::REGRA_CLASSE, $referencia->model, 'Model');

        foreach ($this->pastasDeMigration($tabela->destino) as $pasta) {
            if ($this->migrationExistente($pasta, $referencia) === null) {
                throw new GeracaoDeArquivosException(
                    "Gere antes os arquivos de {$referencia->nomeFisico()}, no mesmo destino ({$tabela->destino->getLabel()})."
                );
            }
        }
    }

    /**
     * Ligação por um campo que não é o id: ele precisa ser da tabela escolhida,
     * poder ser único e já constar na migration dela.
     */
    private function validarCampoDeLigacao(est_model_tabela $tabela, est_model_campo $campo): void
    {
        $ligado = $campo->campoLigacao;

        if ($ligado === null) {
            return;
        }

        $referencia = $campo->tabelaLigacao;
        $this->exigir(self::REGRA_NOME_FISICO, $ligado->nome_fisico, 'Nome físico');

        if ($ligado->tabela_id !== $referencia->id) {
            throw new GeracaoDeArquivosException("O campo de ligação de {$campo->nome_fisico} não pertence a {$referencia->nomeFisico()}.");
        }

        if (! $ligado->tipoEfetivo()->podeSerLigacao()) {
            throw new GeracaoDeArquivosException("O tipo de {$ligado->nome_fisico} não permite usá-lo como campo de ligação.");
        }

        if ($referencia->is($tabela)) {
            return;
        }

        $coluna = $this->colunaLigada($campo);

        foreach ($this->pastasDeMigration($tabela->destino) as $pasta) {
            if (! str_contains(File::get($this->migrationExistente($pasta, $referencia)), "('{$coluna}'")) {
                throw new GeracaoDeArquivosException(
                    "A migration de {$referencia->nomeFisico()} não tem o campo {$ligado->nome_fisico}. Gere os arquivos dela novamente, sobrescrevendo."
                );
            }
        }
    }

    /**
     * Coluna referenciada na outra tabela. As tabelas do sistema têm colunas em
     * minúsculas, embora o cadastro mostre o nome físico em caixa alta.
     */
    private function colunaLigada(est_model_campo $campo): string
    {
        if ($campo->campoLigacao === null) {
            return 'id';
        }

        $coluna = $campo->campoLigacao->nome_fisico;

        return $campo->tabelaLigacao->padrao ? Str::lower($coluna) : $coluna;
    }

    private function exigirSigla(string $sigla): void
    {
        if (! PastaDoModulo::siglaValida($sigla)) {
            throw new GeracaoDeArquivosException("Sigla inválida: {$sigla}");
        }
    }

    private function exigir(string $regra, string $valor, string $campo): void
    {
        if (preg_match($regra, $valor) !== 1) {
            throw new GeracaoDeArquivosException("{$campo} inválido: {$valor}");
        }
    }

    /**
     * @return list<string>
     */
    private function pastasDeMigration(Destino $destino): array
    {
        return match ($destino) {
            Destino::Pai => [database_path('migrations')],
            Destino::Clientes => [database_path('migrations/tenant')],
            Destino::Ambos => [database_path('migrations'), database_path('migrations/tenant')],
        };
    }

    private function migrationExistente(string $pasta, est_model_tabela $tabela): ?string
    {
        return File::glob("{$pasta}/*_create_{$tabela->nomeFisico()}_table.php")[0] ?? null;
    }

    /**
     * A data é sempre posterior à das migrations existentes, para que uma tabela
     * referenciada rode antes mesmo se as duas forem geradas no mesmo segundo.
     */
    private function nomeDaMigration(est_model_tabela $tabela): string
    {
        $ultima = collect([database_path('migrations'), database_path('migrations/tenant')])
            ->flatMap(fn (string $pasta): array => File::glob("{$pasta}/*.php"))
            ->map(fn (string $caminho): string => substr(basename($caminho), 0, 17))
            ->filter(fn (string $data): bool => preg_match('/\A\d{4}_\d{2}_\d{2}_\d{6}\z/', $data) === 1)
            ->max();

        $data = now();

        if ($ultima !== null && $ultima >= $data->format('Y_m_d_His')) {
            $data = Carbon::createFromFormat('Y_m_d_His', $ultima)->addSecond();
        }

        return "{$data->format('Y_m_d_His')}_create_{$tabela->nomeFisico()}_table.php";
    }

    /**
     * @param  Collection<int, est_model_campo>  $campos
     */
    private function model(est_model_tabela $tabela, Collection $campos): string
    {
        $imports = [
            'App\Modulos\Base\ModelBase',
            'Illuminate\Database\Eloquent\Attributes\Fillable',
            'Illuminate\Database\Eloquent\Attributes\Table',
        ];
        $corpo = [];

        // Tabela que só existe no banco pai precisa ser lida de lá, mesmo dentro de uma empresa.
        if ($tabela->destino === Destino::Pai) {
            $imports[] = 'Stancl\Tenancy\Database\Concerns\CentralConnection';
            $corpo[] = '    use CentralConnection;';
        }

        $traducao = $campos->whereNotNull('ordem_traducao')->sortBy('ordem_traducao')->pluck('nome_fisico');
        $corpo[] = "    protected array \$camposDeTraducao = {$this->lista($traducao)};";

        $casts = $campos
            ->mapWithKeys(fn (est_model_campo $campo): array => [
                $campo->nome_fisico => $campo->tipoEfetivo()->cast(),
            ])
            ->filter();

        if ($casts->isNotEmpty()) {
            $linhas = $casts->map(fn (string $cast, string $coluna): string => "            '{$coluna}' => '{$cast}',")->implode("\n");
            $corpo[] = <<<PHP
                /**
                 * @return array<string, string>
                 */
                protected function casts(): array
                {
                    return [
            {$linhas}
                    ];
                }
            PHP;
        }

        $relacoes = [];

        foreach ($campos->filter(fn (est_model_campo $campo): bool => $campo->tabelaLigacao !== null) as $campo) {
            $imports[] = 'Illuminate\Database\Eloquent\Relations\BelongsTo';

            // Um model do mesmo módulo está no mesmo namespace.
            if ($campo->tabelaLigacao->sigla !== $tabela->sigla) {
                $imports[] = $campo->tabelaLigacao->classeDoModel();
            }

            $metodo = Str::camel(Str::beforeLast(Str::lower($campo->nome_fisico), '_id'));

            // Não pode repetir outra relação nem um método do Eloquent.
            if (method_exists(ModelBase::class, $metodo) || isset($relacoes[Str::lower($metodo)])) {
                $metodo = 'relacao'.Str::studly(Str::lower($campo->nome_fisico));
            }

            $relacoes[Str::lower($metodo)] = true;
            $chaveDoDono = $campo->campoLigacao === null ? '' : ", '{$this->colunaLigada($campo)}'";
            $corpo[] = <<<PHP
                public function {$metodo}(): BelongsTo
                {
                    return \$this->belongsTo({$campo->tabelaLigacao->model}::class, '{$campo->nome_fisico}'{$chaveDoDono});
                }
            PHP;
        }

        $usos = collect($imports)->unique()->sort()->map(fn (string $classe): string => "use {$classe};")->implode("\n");
        $conteudo = implode("\n\n", $corpo);

        return <<<PHP
        <?php

        namespace App\Modulos\\{$tabela->sigla}\Models;

        {$usos}

        #[Table('{$tabela->nomeFisico()}')]
        #[Fillable({$this->lista($campos->pluck('nome_fisico'))})]
        class {$tabela->model} extends ModelBase
        {
        {$conteudo}
        }

        PHP;
    }

    private function controller(est_model_tabela $tabela): string
    {
        return <<<PHP
        <?php

        namespace App\Modulos\\{$tabela->sigla}\Controllers;

        use App\Modulos\Base\ControllerBase;
        use App\Modulos\\{$tabela->sigla}\Models\\{$tabela->model};

        class {$tabela->controller} extends ControllerBase
        {
            public function model(): string
            {
                return {$tabela->model}::class;
            }
        }

        PHP;
    }

    private function policy(est_model_tabela $tabela, string $assunto): string
    {
        $metodos = collect(['viewAny' => 'ViewAny', 'view' => 'ViewAny', 'create' => 'Create', 'update' => 'Update', 'delete' => 'Delete'])
            ->map(function (string $acao, string $metodo) use ($tabela, $assunto): string {
                $registro = in_array($metodo, ['viewAny', 'create'], true) ? '' : ", {$tabela->model} \$registro";

                return <<<PHP
                    public function {$metodo}(User \$usuario{$registro}): bool
                    {
                        return \$usuario->can('{$acao}:{$assunto}');
                    }
                PHP;
            })
            ->implode("\n\n");

        return <<<PHP
        <?php

        namespace App\Modulos\\{$tabela->sigla}\Policies;

        use App\Modulos\\{$tabela->sigla}\Models\\{$tabela->model};
        use Illuminate\Foundation\Auth\User;

        class {$tabela->model}Policy
        {
        {$metodos}
        }

        PHP;
    }

    /**
     * @param  Collection<int, est_model_campo>  $campos
     */
    private function migration(est_model_tabela $tabela, Collection $campos): string
    {
        $colunas = ['$table->id();'];
        $chaves = [];
        $unicosAntes = [];

        foreach ($campos as $campo) {
            $nome = $campo->nome_fisico;
            $referencia = $campo->tabelaLigacao;

            if ($referencia !== null && $campo->campoLigacao === null) {
                $colunas[] = "\$table->foreignId('{$nome}')->nullable()->constrained('{$referencia->nomeFisico()}');";

                continue;
            }

            $colunas[] = "\$table->{$campo->tipoEfetivo()->value}('{$nome}')->nullable();";

            if ($referencia === null) {
                continue;
            }

            $coluna = $this->colunaLigada($campo);
            $chaves[] = "\$table->foreign('{$nome}')->references('{$coluna}')->on('{$referencia->nomeFisico()}');";

            // Uma chave estrangeira só pode apontar para uma coluna única.
            if ($referencia->is($tabela)) {
                $colunas[] = "\$table->unique('{$coluna}');";
            } else {
                $unicosAntes["{$referencia->nomeFisico()}.{$coluna}"] = <<<PHP
                        if (! Schema::hasIndex('{$referencia->nomeFisico()}', ['{$coluna}'], 'unique')) {
                            Schema::table('{$referencia->nomeFisico()}', fn (Blueprint \$table) => \$table->unique('{$coluna}'));
                        }


                PHP;
            }
        }

        $antes = implode('', $unicosAntes);
        $definicoes = collect([...array_unique($colunas), ...$chaves, '$table->timestamps();'])
            ->map(fn (string $linha): string => "            {$linha}")
            ->implode("\n");

        return <<<PHP
        <?php

        use Illuminate\Database\Migrations\Migration;
        use Illuminate\Database\Schema\Blueprint;
        use Illuminate\Support\Facades\Schema;

        return new class extends Migration
        {
            public function up(): void
            {
        {$antes}        Schema::create('{$tabela->nomeFisico()}', function (Blueprint \$table) {
        {$definicoes}
                });
            }

            public function down(): void
            {
                Schema::dropIfExists('{$tabela->nomeFisico()}');
            }
        };

        PHP;
    }

    /**
     * @param  Collection<array-key, string>  $valores
     */
    private function lista(Collection $valores): string
    {
        return '['.$valores->map(fn (string $valor): string => "'{$valor}'")->implode(', ').']';
    }
}
