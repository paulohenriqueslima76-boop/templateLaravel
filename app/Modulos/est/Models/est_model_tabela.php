<?php

declare(strict_types=1);

namespace App\Modulos\est\Models;

use App\Actions\SincronizarPermissoes;
use App\Enums\Destino;
use App\Enums\TipoTabela;
use App\Modulos\Base\ControllerBase;
use App\Modulos\Base\ModelBase;
use App\Modulos\Base\PastaDoModulo;
use App\Observers\TabelaObserver;
use Database\Factories\TabelaFactory;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Gate;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Cadastro de uma tabela do sistema, a partir do qual os arquivos são gerados.
 * A tabela física se chama {sigla}_{nome}.
 *
 * @property int $id
 * @property string $sigla
 * @property string $nome
 * @property TipoTabela $tipo
 * @property Destino $destino
 * @property string $model Nome do arquivo/classe do model.
 * @property string $controller Nome do arquivo/classe do controller.
 * @property bool $padrao Tabela do próprio sistema, com arquivos escritos à mão.
 */
#[Fillable(['sigla', 'nome', 'tipo', 'destino', 'model', 'controller'])]
#[ObservedBy(TabelaObserver::class)]
#[Table('est_tabela')]
#[UseFactory(TabelaFactory::class)]
class est_model_tabela extends ModelBase
{
    /** @use HasFactory<TabelaFactory> */
    use CentralConnection, HasFactory;

    protected array $camposDeTraducao = ['sigla', 'nome'];

    public function nomeFisico(): string
    {
        return "{$this->sigla}_{$this->nome}";
    }

    /**
     * @return class-string<ModelBase>
     */
    public function classeDoModel(): string
    {
        return PastaDoModulo::classe($this->sigla, 'Models', $this->model);
    }

    /**
     * @return class-string<ControllerBase>
     */
    public function classeDoController(): string
    {
        return PastaDoModulo::classe($this->sigla, 'Controllers', $this->controller);
    }

    /**
     * Se o usuário logado pode `viewAny`, `create` ou `update` nesta tabela.
     * Pergunta à policy do model; sem o arquivo dela, à permissão direta.
     */
    public function permite(string $habilidade, ?ModelBase $registro = null): bool
    {
        // Tabelas do sistema são protegidas pelos resources delas.
        if (($assunto = SincronizarPermissoes::assunto($this)) === null) {
            return true;
        }

        $usuario = Filament::auth()->user();

        if ($usuario === null) {
            return false;
        }

        $classe = $this->classeDoModel();

        return Gate::getPolicyFor($classe) === null
            ? $usuario->can(ucfirst($habilidade).":{$assunto}")
            : Gate::forUser($usuario)->allows($habilidade, $registro ?? $classe);
    }

    /**
     * Telas de data grid desta tabela.
     *
     * @return HasMany<est_model_gerenciamento, $this>
     */
    public function gerenciamentos(): HasMany
    {
        return $this->hasMany(est_model_gerenciamento::class, 'tabela_id');
    }

    /**
     * @return HasMany<est_model_campo, $this>
     */
    public function campos(): HasMany
    {
        return $this->hasMany(est_model_campo::class, 'tabela_id');
    }

    /**
     * @return HasMany<est_model_campo, $this>
     */
    public function camposDeTraducao(): HasMany
    {
        return $this->campos()->whereNotNull('ordem_traducao')->orderBy('ordem_traducao');
    }

    /**
     * @return Attribute<string, string>
     */
    protected function sigla(): Attribute
    {
        return Attribute::set(fn (string $value): string => mb_strtolower($value));
    }

    /**
     * @return Attribute<string, string>
     */
    protected function nome(): Attribute
    {
        return Attribute::set(fn (string $value): string => mb_strtolower($value));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoTabela::class,
            'destino' => Destino::class,
            'padrao' => 'boolean',
        ];
    }
}
