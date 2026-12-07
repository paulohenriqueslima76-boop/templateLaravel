<?php

declare(strict_types=1);

namespace App\Filament;

use App\Filament\Pages\PaginaFormulario;
use Filament\Facades\Filament;
use Filament\Resources\Events\RecordSaved;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

/**
 * Liga a barra de janelas (resources/js/janelas.js) aos dois painéis.
 */
class Janelas
{
    public const LIMITE = 5;

    public static function registrar(): void
    {
        FilamentView::registerRenderHook(PanelsRenderHook::HEAD_END, function (): string {
            if (! Filament::auth()->check()) {
                return '';
            }

            $painel = Filament::getCurrentOrDefaultPanel()->getId();
            $base = rtrim((string) parse_url(route("filament.{$painel}.pages.dashboard"), PHP_URL_PATH), '/');

            return view('filament.janelas.head', ['config' => [
                'base' => $base,
                // Cada usuário de cada painel (e empresa) tem as próprias janelas.
                'chave' => "janelas:{$base}:".Filament::auth()->id(),
                'limite' => self::LIMITE,
            ]])->render();
        });

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): string => Filament::auth()->check() ? view('filament.janelas.modelos')->render() : '',
        );

        // Telas com formulário avisam a barra se há alterações e como salvar.
        FilamentView::registerRenderHook(PanelsRenderHook::PAGE_END, function (): string {
            $pagina = Livewire::current();
            $metodo = match (true) {
                $pagina instanceof EditRecord => 'save',
                $pagina instanceof CreateRecord => 'create',
                $pagina instanceof PaginaFormulario && ! $pagina->somenteLeitura() => 'salvar',
                default => null,
            };

            return $metodo === null ? '' : "<div x-data=\"janelaDeFormulario(\$wire, '{$metodo}')\"></div>";
        });

        Event::listen(RecordSaved::class, function (Model $record, array $data, Page $page): void {
            $page->dispatch('janela-salva');
        });
    }
}
