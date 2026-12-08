<?php

declare(strict_types=1);

namespace App\Modulos\est\Controllers;

use App\Modulos\Base\ControllerBase;
use App\Modulos\est\Models\est_model_gerenciamento_grupo_botao;

class est_controller_gerenciamento_grupo_botao extends ControllerBase
{
    public function model(): string
    {
        return est_model_gerenciamento_grupo_botao::class;
    }
}
