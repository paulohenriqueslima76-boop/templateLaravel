<?php

declare(strict_types=1);

namespace App\Models;

use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * Uma empresa (tenant). Cada empresa tem o seu próprio banco de dados.
 *
 * O `id` é o slug da empresa e aparece na URL: /app/{id}.
 *
 * @property string $id
 * @property string $name
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase;
    use HasDomains;

    // O id é o slug informado no cadastro: não é autoincremento nem gerado.
    public function getIncrementing(): bool
    {
        return false;
    }

    public function getKeyType(): string
    {
        return 'string';
    }

    public function shouldGenerateId(): bool
    {
        return false;
    }

    /**
     * Colunas reais da tabela `tenants`. Qualquer outro atributo
     * é guardado na coluna JSON `data`.
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'created_at',
            'updated_at',
        ];
    }
}
