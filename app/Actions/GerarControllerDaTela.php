<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\GeracaoDeArquivosException;
use App\Modulos\Base\PastaDoModulo;
use App\Modulos\est\Models\est_model_formulario;
use App\Modulos\est\Models\est_model_gerenciamento;
use Illuminate\Support\Facades\File;

/**
 * Gera o arquivo do controller de um gerenciamento ou formulário. Um arquivo que
 * já existe nunca é reescrito, para não apagar funções escritas à mão.
 */
class GerarControllerDaTela
{
    public const REGRA_GERENCIAMENTO = '/\A[a-z][a-z0-9]{0,9}_gerenciamento(_[a-z0-9]+)+\z/';

    public const REGRA_FORMULARIO = '/\A[a-z][a-z0-9]{0,9}_form(_[a-z0-9]+)+\z/';

    /**
     * @return bool Falso quando o arquivo já existia.
     *
     * @throws GeracaoDeArquivosException
     */
    public function handle(est_model_gerenciamento|est_model_formulario $tela): bool
    {
        if (app()->isProduction()) {
            throw new GeracaoDeArquivosException('A geração de arquivos é desativada em produção.');
        }

        $regra = $tela instanceof est_model_formulario ? self::REGRA_FORMULARIO : self::REGRA_GERENCIAMENTO;

        // O nome vira código PHP: nada além dele vindo do banco entra no arquivo.
        if (preg_match($regra, $tela->controller) !== 1) {
            throw new GeracaoDeArquivosException("Controller inválido: {$tela->controller}");
        }

        $sigla = $tela->siglaDaPasta();

        if (! PastaDoModulo::siglaValida($sigla)) {
            throw new GeracaoDeArquivosException("Sigla inválida: {$sigla}");
        }

        $caminho = PastaDoModulo::arquivo($sigla, $tela->tipoDePasta(), $tela->controller);

        if (File::exists($caminho)) {
            return false;
        }

        $base = class_basename($tela->baseDoController());

        File::ensureDirectoryExists(dirname($caminho));
        File::put($caminho, <<<PHP
        <?php

        namespace App\Modulos\\{$sigla}\\{$tela->tipoDePasta()};

        use App\Modulos\Base\\{$base};

        class {$tela->controller} extends {$base} {}

        PHP);

        return true;
    }
}
