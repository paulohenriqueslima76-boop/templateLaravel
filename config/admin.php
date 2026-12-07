<?php

/*
|--------------------------------------------------------------------------
| Primeiro administrador do painel central
|--------------------------------------------------------------------------
|
| Usado pelo DatabaseSeeder (`php artisan migrate --seed`). Sem ADMIN_PASSWORD
| a senha é "password" fora de produção; em produção ela é obrigatória.
|
*/

return [

    'name' => env('ADMIN_NAME', 'Admin'),

    'email' => env('ADMIN_EMAIL', 'admin@admin.com'),

    'password' => env('ADMIN_PASSWORD'),

];
