<?php

namespace App\Providers\Filament;

use App\Filament\Pages\PaginaFormulario;
use App\Filament\Pages\PaginaGerenciamento;
use App\Filament\Pages\PaginaModulo;
use App\Http\Middleware\EnsureSessionBelongsToTenant;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Stancl\Tenancy\Middleware\InitializeTenancyByPath;

/**
 * Painel de cada empresa: /app/{tenant}
 *
 * O {tenant} da URL identifica a empresa, e o InitializeTenancyByPath troca a
 * conexão padrão para o banco dela. Os usuários deste painel (guard `tenant`)
 * vivem no banco da empresa.
 */
class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('app')
            ->path('app/{tenant}')
            ->authGuard('tenant')
            ->login()
            // Panel::getUrl() não sabe preencher o {tenant}; o homeUrl gera a URL pela rota.
            ->homeUrl(fn (): string => route('filament.app.pages.dashboard'))
            ->brandName(fn (): string => tenant('name') ?? config('app.name'))
            ->colors([
                'primary' => Color::Indigo,
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\Filament\App\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\Filament\App\Pages')
            ->pages([
                Dashboard::class,
                PaginaModulo::class,
                PaginaGerenciamento::class,
                PaginaFormulario::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\Filament\App\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Persistentes: também rodam nas requisições AJAX do Livewire,
            // para que elas usem o banco da empresa certa.
            ->middleware([
                InitializeTenancyByPath::class,
                EnsureSessionBelongsToTenant::class,
            ], isPersistent: true)
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
