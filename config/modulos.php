<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pasta dos módulos
    |--------------------------------------------------------------------------
    |
    | Onde as pastas dos módulos são criadas e os arquivos são gerados. As
    | classes são sempre App\Modulos\..., então fora dos testes ela deve
    | continuar sendo app/Modulos.
    |
    */

    'pasta' => env('MODULOS_PASTA') ? base_path(env('MODULOS_PASTA')) : app_path('Modulos'),

];
