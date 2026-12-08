<?php

namespace App\Providers;

use App\Filament\Janelas;
use App\Filament\ShieldDoSistema;
use App\Http\Middleware\EnsureSessionBelongsToTenant;
use App\Http\Responses\LoginResponse;
use App\Policies\RolePolicy;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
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

        $this->app->scoped('filament-shield', fn (): ShieldDoSistema => new ShieldDoSistema);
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

        Janelas::registrar();

        // Ajustes de visual dos dois painéis.
        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): string => view('filament.tema')->render(),
        );
    }
}
