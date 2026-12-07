# templateLaravel
template multinancy

Laravel 13 + Filament 5 + [stancl/tenancy](https://tenancyforlaravel.com) (um banco de dados por empresa) + [Filament Shield](https://filamentphp.com/plugins/bezhansalleh-shield) (papéis e permissões).

## Começando um projeto a partir do template

```bash
composer setup      # dependências, .env, banco, dados iniciais e assets
php artisan serve
```

Entre em `/admin` com `admin@admin.com` / `password` (mude com `ADMIN_EMAIL` e `ADMIN_PASSWORD` no `.env`; em produção a senha é obrigatória).

As migrations criam só o esquema. Os dados vêm do `DatabaseSeeder`, que pode ser executado de novo sem duplicar nem desfazer ajustes:

- `EstruturaSeeder`: os módulos **Estrutura** e **Operacional** e o cadastro das tabelas e campos do sistema.
- `TelasDaEstruturaSeeder`: para cada tabela do sistema, um gerenciamento, um formulário, o botão **Visualizar** e um ícone no módulo Operacional.
- Permissões do Shield e o administrador.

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

Em `/admin` → Tabelas → editar → aba **Gerenciamento**, cada registro é uma tela: colunas, filtros, botões, grupos de botões, formulários e ícones. A tela funciona depois que os arquivos da tabela foram gerados e a migration rodou (`php artisan migrate`, ou `php artisan tenants:migrate` para tabelas das empresas).

Para ela aparecer no menu, crie um **ícone** (aba **Ícones**: nome, ícone, cor e módulo). O nome entra no menu, dentro do módulo, e o desenho colorido fica na página do módulo (**Visão geral**).

### Controllers das telas

Cada gerenciamento e cada formulário tem um controller próprio em `app/Http/Controllers`, criado pelo botão **Gerar controller** (um arquivo existente nunca é reescrito):

| | Nome | Herda de | Pode sobrescrever |
|---|---|---|---|
| Gerenciamento | `{sigla}_gerenciamento_{nome}` | `BaseGerenciamento` | `consulta()`: o que a grid lista |
| Formulário | `{sigla}_form_{gerenciamento}_{nome físico}` | `BaseForm` | `antesDeSalvar()` e `depoisDeSalvar()` |

A **action** de um botão é uma função que recebe os registros selecionados, procurada primeiro no controller da tela (gerenciamento ou formulário) e depois no da tabela; o texto retornado é mostrado ao usuário:

```php
use Illuminate\Database\Eloquent\Collection;

public function aprovar(Collection $registros): ?string
{
    return "{$registros->count()} aprovado(s)";
}
```

Nas colunas, a aba **Parâmetros** define o que é pesquisável e ordenável. A aba **Filtros** escolhe os campos filtráveis (o controle segue o tipo do campo).

### Formulários

Na aba **Formulários** do gerenciamento: componentes ligados a campos da tabela, tab pages, grupos de componentes (cartões), botões e grupos de botões. Um botão do gerenciamento abre o formulário pela opção **Abrir formulário**: com seleção obrigatória ele edita o registro marcado; sem ela, cadastra um novo.

O que é aberto de dentro de outra tela (formulário pelo botão, gerenciamento pela seta do FK) aparece em **pop-up**; o menu lateral continua abrindo em tela cheia.

Cada componente tem **Parâmetros** (obrigatório, somente leitura, invisível) e **Máscara**:

- Texto: formato livre, como `###-##-##` (`#` número, `A` letra, `*` qualquer um). O valor é gravado já formatado.
- Número: `1.234` ou `1.234,56`. Data e hora: `dd/mm/aaaa`, `mm/aaaa`, `hh:mm`...

Componentes especiais:

- **Senha**: gravada cifrada (hash, não dá para ler de volta), nunca volta para a tela e aparece como `••••••` no grid. Em branco mantém a atual.
- **FK**: mostra a Tradução do registro ligado. Vazio, a lupa abre a lista para escolher; preenchido, a seta abre o primeiro gerenciamento da tabela ligada, filtrado no registro, e o X limpa.

Formulários de tabelas do próprio sistema são apenas para consulta.

"Gerar arquivos" com **sobrescrever** apaga as funções que você escreveu no controller.

## Arquivos principais

- `app/Models/Tenant.php`: a empresa (o `id` é o slug da URL).
- `app/Providers/TenancyServiceProvider.php`: o que acontece ao criar/excluir empresa e ao entrar no contexto de uma empresa.
- `app/Providers/Filament/AdminPanelProvider.php` e `AppPanelProvider.php`: os dois painéis.
- `app/Filament/Resources`: recursos do painel central. `app/Filament/App/Resources`: recursos do painel da empresa.
- `database/migrations`: banco central. `database/migrations/tenant`: banco de cada empresa.

## Comandos úteis

```bash
php artisan migrate --seed          # banco central + estrutura, telas, permissões e administrador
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
