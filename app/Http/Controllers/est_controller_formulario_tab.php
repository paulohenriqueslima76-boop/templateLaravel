<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\est_model_formulario_tab;

class est_controller_formulario_tab extends ControllerBase
{
    public function model(): string
    {
        return est_model_formulario_tab::class;
    }
}
