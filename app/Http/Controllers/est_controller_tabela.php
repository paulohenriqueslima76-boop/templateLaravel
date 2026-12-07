<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\est_model_tabela;

class est_controller_tabela extends ControllerBase
{
    public function model(): string
    {
        return est_model_tabela::class;
    }
}
