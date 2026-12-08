<?php

declare(strict_types=1);

namespace App\Modulos\Base;

use Illuminate\Support\Str;

/**
 * Gerenciamentos e formulários têm um controller próprio, cujo nome fica na
 * coluna `controller`. A tela funciona mesmo antes de o arquivo ser gerado.
 */
trait TemControllerDeTela
{
    /**
     * @return class-string Base que o controller precisa estender.
     */
    abstract public function baseDoController(): string;

    /**
     * Sigla do módulo em cuja pasta o controller fica.
     */
    abstract public function siglaDaPasta(): string;

    /**
     * Subpasta do módulo: Gerenciamentos ou Formularios.
     */
    abstract public function tipoDePasta(): string;

    /**
     * Nome sugerido, no padrão {sigla}_{tipo}_{nome}.
     */
    abstract protected function nomeBaseDoController(): string;

    public static function bootTemControllerDeTela(): void
    {
        static::creating(function (self $tela): void {
            if (blank($tela->controller)) {
                $tela->controller = $tela->controllerLivre();
            }
        });
    }

    public function classeDoController(): string
    {
        return PastaDoModulo::classe($this->siglaDaPasta(), $this->tipoDePasta(), $this->controller);
    }

    public function controlador(): ?object
    {
        $classe = $this->classeDoController();

        return is_subclass_of($classe, $this->baseDoController()) ? app($classe) : null;
    }

    protected static function parteDoNome(string $texto): string
    {
        return Str::of($texto)->slug('_')->replaceMatches('/[^a-z0-9_]/', '')->trim('_')->toString() ?: 'tela';
    }

    private function controllerLivre(): string
    {
        $base = $this->nomeBaseDoController();
        $nome = $base;

        for ($numero = 2; static::query()->where('controller', $nome)->exists(); $numero++) {
            $nome = "{$base}_{$numero}";
        }

        return $nome;
    }
}
