<?php

namespace App\Providers;

use App\Http\Middleware\EnsureSessionBelongsToTenant;
use App\Http\Responses\LoginResponse;
use App\Policies\RolePolicy;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            \Filament\Auth\Http\Responses\Contracts\LoginResponse::class,
            LoginResponse::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, [EnsureSessionBelongsToTenant::class, 'rememberTenantOnLogin']);

        // O model Role é do Spatie (fora de app/Models), então a policy do Shield
        // não é descoberta automaticamente.
        Gate::policy(Role::class, RolePolicy::class);

        // Pinta o ícone de cada módulo no menu lateral com a cor cadastrada.
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): HtmlString => new HtmlString('<style>.modulo-grupo > .fi-sidebar-group-btn > .fi-icon { color: var(--modulo-cor); }</style>'),
        );
    }
}
