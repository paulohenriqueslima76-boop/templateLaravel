<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A sessão é compartilhada entre todas as empresas (mesmo cookie), e os IDs de
 * usuário se repetem entre bancos. Sem esta checagem, quem está logado como o
 * usuário #1 da empresa A seria tratado como o usuário #1 da empresa B ao
 * trocar a URL. Aqui a sessão fica "presa" à empresa onde o login foi feito.
 */
class EnsureSessionBelongsToTenant
{
    public const SESSION_KEY = 'tenant_auth_id';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('tenant');
        $loginKey = $guard->getName();

        if ($request->session()->has($loginKey)
            && $request->session()->get(self::SESSION_KEY) !== tenant()?->getTenantKey()) {
            $request->session()->forget([$loginKey, self::SESSION_KEY]);
        }

        return $next($request);
    }

    /**
     * Registrado em AppServiceProvider: grava a empresa no momento do login.
     */
    public static function rememberTenantOnLogin(Login $event): void
    {
        if ($event->guard === 'tenant' && tenancy()->initialized) {
            session()->put(self::SESSION_KEY, tenant()->getTenantKey());
        }
    }
}
