<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\est_model_formulario;

class est_controller_formulario extends ControllerBase
{
    public function model(): string
    {
        return est_model_formulario::class;
    }
}
