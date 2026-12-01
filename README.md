# Gastos: controlo de despesas pessoais

Aplicação web para registar despesas e perceber para onde vai o dinheiro em cada mês.

O projeto tem duas partes independentes que comunicam por uma API JSON:

| Pasta | O que é | Tecnologia |
|---|---|---|
| [`backend/`](backend/) | API REST | Laravel 13 (PHP), Sanctum, SQLite |
| [`frontend/`](frontend/) | Interface (SPA) | Vue 3, Vue Router, Vite |

## O que faz

**Conta e autenticação**
- Registo, início e fim de sessão
- Confirmação do e-mail antes de usar a aplicação
- Recuperação da palavra-passe por e-mail

**Despesas**
- Adicionar, editar e eliminar despesas (descrição, valor, data e categoria)
- Vista por mês, com o total gasto
- Gráfico com o total por categoria no mês
- Filtros por categoria e pesquisa pela descrição

**Categorias**
- Cada utilizador tem as suas categorias. As contas novas começam com 7 (Alimentação, Transporte…)
- Criar, renomear e eliminar categorias. Ao eliminar uma categoria, as despesas não se perdem: ficam "Sem categoria"

A interface e as mensagens estão em português de Portugal e os valores em euros.

## Segurança

- Sessão num cookie `HttpOnly` + `SameSite=strict`: o JavaScript nunca vê nem guarda tokens
- Proteção CSRF e cabeçalhos de segurança em todas as respostas da API
- Palavras-passe guardadas com **argon2id**, com mínimo de 12 caracteres, e recusa das que aparecem em fugas de dados conhecidas
- Limite de tentativas no login, no registo e na recuperação de palavra-passe
- Respostas iguais para e-mails registados e não registados, para não revelar quem tem conta
- Cada utilizador só vê e altera os seus dados. Pedir a despesa ou categoria de outra pessoa devolve `404`
- Valores guardados em cêntimos (números inteiros), sem erros de arredondamento

## Requisitos

- **PHP 8.3+** e **Composer** (no Windows/macOS, o [Laravel Herd](https://herd.laravel.com) instala os dois)
- **Node.js** 22.18+ ou 24.12+

## Como pôr a funcionar

### 1. Backend (API)

```bash
cd backend
composer install
cp .env.example .env          # Windows (PowerShell): Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed    # cria a base de dados SQLite e os dados de demonstração
php artisan serve             # API em http://127.0.0.1:8000
```

Se o `migrate` perguntar se quer criar o ficheiro `database/database.sqlite`, responda **yes**.

### 2. Frontend (interface)

Noutro terminal:

```bash
cd frontend
npm install
npm run dev                   # aplicação em http://localhost:5173
```

### 3. Usar

Abra **http://localhost:5173** e entre com o utilizador de demonstração:

- **E-mail:** `test@example.com`
- **Palavra-passe:** `password`

Também pode criar uma conta nova. Em desenvolvimento **nenhum e-mail é enviado**: os e-mails de confirmação e de recuperação de palavra-passe ficam escritos em `backend/storage/logs/laravel.log`. Copie de lá o link.

> O frontend tem de ser aberto pelo endereço do Vite (`localhost:5173`). O Vite reencaminha os pedidos `/api` para o Laravel, por isso, para o navegador, tudo vem do mesmo endereço e os cookies de sessão funcionam.

## Comandos úteis

Na pasta `backend/`:

| Comando | Para quê |
|---|---|
| `php artisan test` | Corre os testes automatizados |
| `php artisan migrate:fresh --seed` | ⚠️ Apaga **todos** os dados e repõe os dados de demonstração |
| `php artisan route:list --path=api` | Lista todos os endpoints da API |
| `vendor/bin/pint` | Formata o código PHP |

Na pasta `frontend/`:

| Comando | Para quê |
|---|---|
| `npm run dev` | Servidor de desenvolvimento |
| `npm run build` | Gera a versão final em `dist/` |

## API

Todos os endpoints estão em `/api` e respondem em JSON. Os de despesas e categorias exigem sessão iniciada e e-mail confirmado.

| Método | Endpoint | Descrição |
|---|---|---|
| `POST` | `/register`, `/login`, `/logout` | Conta e sessão |
| `POST` | `/forgot-password`, `/reset-password` | Recuperação da palavra-passe |
| `POST` | `/email/verify/{id}/{hash}` | Confirmar o e-mail (link assinado enviado por e-mail) |
| `GET` | `/user` | Utilizador com sessão iniciada |
| `GET` | `/expenses?month=2026-12&category_id=3&search=super` | Despesas do mês, totais e totais por categoria |
| `POST` `GET` `PUT` `DELETE` | `/expenses`, `/expenses/{id}` | Criar, ver, alterar e eliminar despesas |
| `GET` `POST` `PUT` `DELETE` | `/categories`, `/categories/{id}` | Listar, criar, renomear e eliminar categorias |

Os valores são sempre enviados e recebidos em **cêntimos**: `"amount_cents": 1250` corresponde a 12,50 €.

## Antes de pôr em produção

- `APP_ENV=production`, `APP_DEBUG=false` e `SESSION_SECURE_COOKIE=true` (só com HTTPS)
- Configurar um serviço de e-mail real (`MAIL_*` no `.env`)
- Servir o frontend (`npm run build`) e a API no **mesmo domínio**, com um proxy que encaminhe `/api` e `/sanctum` para o Laravel
- Atualizar `APP_URL`, `FRONTEND_URL` e `SANCTUM_STATEFUL_DOMAINS` para o domínio real
- **Não** correr o seeder: cria um utilizador com uma palavra-passe conhecida
