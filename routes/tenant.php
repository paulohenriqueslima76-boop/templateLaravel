<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Rotas de tenant (empresa)
|--------------------------------------------------------------------------
|
| A empresa é identificada pelo caminho da URL: /app/{tenant}/...
| O painel Filament de cada empresa (App\Providers\Filament\AppPanelProvider)
| já é registrado com esse prefixo e com o middleware InitializeTenancyByPath.
|
| Para rotas próprias fora do Filament, use o mesmo padrão:
|
| Route::middleware(['web', \Stancl\Tenancy\Middleware\InitializeTenancyByPath::class])
|     ->prefix('app/{tenant}')
|     ->group(function () {
|         Route::get('/relatorio', fn () => 'Empresa: '.tenant('name'));
|     });
|
*/
