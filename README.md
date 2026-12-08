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

- `EstruturaSeeder`: o módulo **Estrutura** e o cadastro das tabelas e campos do sistema.
- `TelasDaEstruturaSeeder`: para cada tabela do sistema, um gerenciamento, um formulário e o botão **Visualizar**. Só Tabelas, Gerenciamentos, Ícones e Formulários ganham ícone, no módulo Estrutura.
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

Em `/admin` → **Gerenciamentos** (ou Tabelas → editar → aba **Gerenciamento**), cada registro é uma tela: colunas, filtros, botões, grupos de botões, formulários e ícones. A tela funciona depois que os arquivos da tabela foram gerados e a migration rodou (`php artisan migrate`, ou `php artisan tenants:migrate` para tabelas das empresas).

Para ela aparecer no menu, crie um **ícone** (cadastro **Ícones** ou aba **Ícones** da tela: nome, ícone, cor e módulo). O nome entra no menu, dentro do módulo, e o desenho colorido fica na página do módulo (**Visão geral**). Nas tabelas do sistema que têm cadastro próprio no Filament, o ícone abre o cadastro (que já está no menu) em vez da tela de consulta.

### Controllers das telas

Cada gerenciamento e cada formulário tem um controller próprio na pasta do módulo, criado pelo botão **Gerar controller** (um arquivo existente nunca é reescrito):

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

Em `/admin` → **Formulários** (ou na aba **Formulários** do gerenciamento): componentes ligados a campos da tabela, tab pages, grupos de componentes (cartões), botões e grupos de botões. Um botão do gerenciamento abre o formulário pela opção **Abrir formulário**: com seleção obrigatória ele edita o registro marcado; sem ela, cadastra um novo.

Todo formulário já vem com a aba **Geral**; as tab pages cadastradas entram depois dela, no mesmo card.

Cada componente tem **Parâmetros** (obrigatório, somente leitura, invisível) e **Máscara**:

- Texto: formato livre, como `###-##-##` (`#` número, `A` letra, `*` qualquer um). O valor é gravado já formatado.
- Número: `1.234` ou `1.234,56`. Data e hora: `dd/mm/aaaa`, `mm/aaaa`, `hh:mm`...

Componentes especiais:

- **Senha**: gravada cifrada (hash, não dá para ler de volta), nunca volta para a tela e aparece como `••••••` no grid. Em branco mantém a atual.
- **FK**: mostra a Tradução do registro ligado. Vazio, a lupa abre a lista para escolher; preenchido, a seta abre o primeiro gerenciamento da tabela ligada, filtrado no registro, e o X limpa.

Formulários de tabelas do próprio sistema são apenas para consulta.

"Gerar arquivos" com **sobrescrever** apaga as funções que você escreveu no controller.

## Permissões de tabelas e formulários

Ao cadastrar, alterar ou excluir uma tabela ou um formulário, o Shield é atualizado sozinho no banco pai e no de cada empresa, conforme o destino da tabela. O `super_admin` recebe tudo; para os outros papéis, marque na aba de permissões personalizadas da tela de papéis.

| Cadastro | Permissões | O que bloqueiam |
|---|---|---|
| Tabela | ver, criar, editar, excluir | ver: gerenciamento e menu; criar e editar: salvar no formulário |
| Formulário | abrir | a tela do formulário |

- Além delas, o papel precisa das páginas `PaginaGerenciamento` e `PaginaFormulario`.
- **Gerar arquivos** cria também a policy em `app/Modulos/{sigla}/Policies`. As telas perguntam à policy, então você pode ajustar a regra nela.
- As telas não têm botão próprio de excluir, e as funções dos seus botões não são bloqueadas sozinhas: confira nelas com `Gate::authorize('delete', $registro)`.
- As tabelas do sistema continuam protegidas pelos resources do Filament.

## Barra de janelas

No desktop (a partir de 1024px), o que é aberto pelo menu, por um ícone, pelo botão que abre formulário ou pela seta do FK vira uma **janela** na barra de baixo, e continua como estava enquanto você usa outra. A mesma tela pode ser aberta várias vezes (`Tabelas`, `Tabelas (2)`...). São no máximo 5 (o contador no canto direito mostra quantas há): a sexta fecha a mais antiga. Se a janela a fechar tem alterações não salvas, ela é mostrada com a pergunta **Salvar? Sim / Não / Cancelar**. No celular não há janelas: cada link só abre a tela.

O código está em `resources/js/janelas.js` (a barra), `resources/views/filament/janelas` (visual, com componentes do Filament) e `app/Filament/Janelas.php` (a ligação com os painéis; o limite é `Janelas::LIMITE`).

## Pastas dos módulos

Cada módulo tem uma pasta em `app/Modulos` com o nome da sigla, criada junto com ele (fora de produção). Excluir o módulo não apaga a pasta.

```
app/Modulos/
├── Base/               ModelBase, ControllerBase, BaseGerenciamento, BaseForm
├── est/
│   ├── Models/         est_model_{tabela}
│   ├── Controllers/    est_controller_{tabela}
│   ├── Gerenciamentos/ est_gerenciamento_{nome}
│   ├── Formularios/    est_form_{gerenciamento}_{nome físico}
│   └── Policies/       permissões de cada model
└── {sigla}/            as mesmas pastas, para cada módulo criado
```

A sigla de uma tabela é a de um módulo: é a pasta dele que recebe os arquivos gerados. As migrations continuam em `database/migrations`.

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

# Depois de criar um resource do Filament (código), gere a policy dele e sincronize:
php artisan shield:generate --resource=NomeResource --panel=admin --option=policies   # sobrescreve a policy desse resource
php artisan permissoes:sincronizar                                                    # permissões no banco pai e nas empresas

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
