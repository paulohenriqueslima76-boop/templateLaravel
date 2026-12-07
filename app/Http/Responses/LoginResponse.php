<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LoginResponse as Responsable;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/**
 * O Filament redireciona após o login para Panel::getUrl(), que no painel
 * /app/{tenant} devolveria o caminho literal "app/{tenant}". Usamos o homeUrl
 * do painel (definido em AppPanelProvider), que é gerado com a rota e o tenant.
 */
class LoginResponse implements Responsable
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        return redirect()->intended(Filament::getHomeUrl() ?? Filament::getUrl());
    }
}
