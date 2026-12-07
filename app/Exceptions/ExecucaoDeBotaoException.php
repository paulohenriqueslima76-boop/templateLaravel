<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

/**
 * Botão de gerenciamento que não pode ser executado. A mensagem é mostrada ao usuário.
 */
class ExecucaoDeBotaoException extends Exception {}
