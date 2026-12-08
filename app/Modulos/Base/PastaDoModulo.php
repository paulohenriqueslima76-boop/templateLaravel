<?php

declare(strict_types=1);

namespace App\Modulos\Base;

use Illuminate\Support\Facades\File;

/**
 * Cada módulo tem uma pasta em app/Modulos, com o nome da sigla em minúsculas e
 * uma subpasta por tipo de arquivo. O que é comum a todos fica em Base.
 */
class PastaDoModulo
{
    public const TIPOS = ['Models', 'Controllers', 'Gerenciamentos', 'Formularios', 'Policies'];

    /** A sigla vira pasta e namespace. "base" é a pasta das classes comuns. */
    public static function siglaValida(string $sigla): bool
    {
        return preg_match('/\A[a-z][a-z0-9]{0,9}\z/', $sigla) === 1 && $sigla !== 'base';
    }

    public static function classe(string $sigla, string $tipo, string $nome): string
    {
        return "App\\Modulos\\{$sigla}\\{$tipo}\\{$nome}";
    }

    public static function arquivo(string $sigla, string $tipo, string $nome): string
    {
        return config('modulos.pasta')."/{$sigla}/{$tipo}/{$nome}.php";
    }

    public static function criar(string $sigla): void
    {
        if (! self::siglaValida($sigla)) {
            return;
        }

        foreach (self::TIPOS as $tipo) {
            $pasta = config('modulos.pasta')."/{$sigla}/{$tipo}";
            File::ensureDirectoryExists($pasta);

            // O git não guarda pasta vazia.
            if (File::isEmptyDirectory($pasta)) {
                File::put("{$pasta}/.gitkeep", '');
            }
        }
    }
}
