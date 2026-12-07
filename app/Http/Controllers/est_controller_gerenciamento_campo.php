<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\est_model_gerenciamento_campo;

class est_controller_gerenciamento_campo extends ControllerBase
{
    public function model(): string
    {
        return est_model_gerenciamento_campo::class;
    }
}
