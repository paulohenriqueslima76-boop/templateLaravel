# templateLaravel
template multinancy

Laravel 13 + Filament 5 + [stancl/tenancy](https://tenancyforlaravel.com) (um banco de dados por empresa) + [Filament Shield](https://filamentphp.com/plugins/bezhansalleh-shield) (papéis e permissões).

## Começando um projeto a partir do template

```bash
composer setup      # dependências, .env, banco, dados iniciais e assets
php artisan serve
```

Entre em `/admin` com `admin@admin.com` / `password` (mude com `ADMIN_EMAIL` e `ADMIN_PASSWORD` no `.env`; em produção a senha é obrigatória).

As migrations já criam o módulo Estrutura e o cadastro das tabelas e campos dele; o `DatabaseSeeder` cria as permissões e o administrador.

## Como funciona

| | Painel central | Painel da empresa |
|---|---|---|
| URL | `/admin` | `/app/{empresa}` |
| Banco | `database/database.sqlite` | `database/tenant{empresa}.sqlite` (um por empresa) |
| Guard | `web` | `tenant` |
| Quem usa | Super admin do SaaS | Usuários de cada empresa |
| Papéis/permissões (Shield) | No banco central | No banco de cada empresa |

- **Cadastrar empresa** (`/admin` → Empresas → Criar): cria o banco da empresa, roda as migrations de `database/migrations/tenant`, gera as permissões do Shield e cria o primeiro usuário com o papel `super_admin`.
- **Excluir empresa** apaga o banco dela.
- A empresa é identificada pelo caminho da URL (`InitializeTenancyByPath`). Sessões e fila ficam sempre no banco central; o cache fica no banco de cada empresa.
- Uma sessão fica presa à empresa onde o login foi feito (`EnsureSessionBelongsToTenant`): abrir outra empresa no mesmo navegador exige login nela.

## Telas de gerenciamento (data grid)

Em `/admin` → Tabelas → editar → aba **Gerenciamento**, cada registro é uma tela: colunas, botões e grupos de botões. A tela aparece no menu, no módulo com a sigla da tabela, depois que os arquivos foram gerados e a migration rodou (`php artisan migrate`, ou `php artisan tenants:migrate` para tabelas das empresas).

A **action** de um botão é uma função do controller da tabela que recebe os registros selecionados; o texto retornado é mostrado ao usuário:

```php
use Illuminate\Database\Eloquent\Collection;

public function aprovar(Collection $registros): ?string
{
    return "{$registros->count()} aprovado(s)";
}
```

"Gerar arquivos" com **sobrescrever** apaga as funções que você escreveu no controller.

## Arquivos principais

- `app/Models/Tenant.php`: a empresa (o `id` é o slug da URL).
- `app/Providers/TenancyServiceProvider.php`: o que acontece ao criar/excluir empresa e ao entrar no contexto de uma empresa.
- `app/Providers/Filament/AdminPanelProvider.php` e `AppPanelProvider.php`: os dois painéis.
- `app/Filament/Resources`: recursos do painel central. `app/Filament/App/Resources`: recursos do painel da empresa.
- `database/migrations`: banco central. `database/migrations/tenant`: banco de cada empresa.

## Comandos úteis

```bash
php artisan migrate --seed          # banco central + permissões e administrador
php artisan tenants:migrate         # bancos de todas as empresas

# Depois de criar um resource novo, gere policies e permissões:
php artisan shield:generate --all --panel=admin                                    # central
php artisan shield:generate --all --panel=app --option=policies                    # policies (código, compartilhado)
php artisan tenants:run shield:generate --option="all=1" --option="panel=app" --option="option=permissions"   # permissões em cada empresa

php artisan shield:super-admin --panel=admin    # tornar um usuário central super_admin
php artisan test
```

## Requisitos

PHP 8.4 com as extensões `intl` e `zip`.

Rodando no GitHub Codespaces, ajuste `APP_URL` no `.env` para a URL encaminhada da porta 8000 (`https://<codespace>-8000.app.github.dev`).

## Em produção

- Restrinja `trustProxies` em `bootstrap/app.php` aos IPs do seu proxy.
- Troque `->shouldBeQueued(false)` por `true` em `TenancyServiceProvider` para criar os bancos em fila.
- Com MySQL/PostgreSQL, o usuário do banco precisa de permissão para criar bancos.
