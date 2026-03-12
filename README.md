# 🚀 Labzz Chat — Sistema de Chat em Tempo Real

[![PHP](https://img.shields.io/badge/PHP-8.3-blue?logo=php)](https://php.net)
[![Laravel](https://img.shields.io/badge/Laravel-11-red?logo=laravel)](https://laravel.com)
[![Next.js](https://img.shields.io/badge/Next.js-14-black?logo=next.js)](https://nextjs.org)
[![TypeScript](https://img.shields.io/badge/TypeScript-5-blue?logo=typescript)](https://typescriptlang.org)
[![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker)](https://docker.com)

Sistema de chat em tempo real full stack desenvolvido como teste técnico para a vaga de **Desenvolvedor Full Stack PHP** na **Labzz/Toolzz**.

---

## 📐 Arquitetura

```
┌─────────────────────────────────────────────────────────────────┐
│                         NGINX (porta 80)                         │
│                     Reverse Proxy / Gateway                      │
└────────────────┬────────────────────────────┬───────────────────┘
                 │                            │
        ┌────────▼────────┐         ┌────────▼────────┐
        │  Next.js 14     │         │  Laravel 11 API  │
        │  (porta 3000)   │         │  (porta 8000)    │
        │  React + TS     │         │  PHP 8.3 + TS    │
        └─────────────────┘         └────────┬─────────┘
                                             │
           ┌─────────────────────────────────┤
           │                                 │
  ┌────────▼────────┐              ┌─────────▼────────┐
  │  Laravel Reverb │              │   Queue Worker    │
  │  WebSocket      │              │   (Redis)         │
  │  (porta 8080)   │              └──────────────────┘
  └─────────────────┘
           │
  ┌────────▼────────┐  ┌──────────────┐  ┌─────────────────┐
  │   PostgreSQL    │  │    Redis      │  │  Elasticsearch  │
  │   (porta 5432)  │  │  (porta 6379) │  │  (porta 9200)   │
  └─────────────────┘  └──────────────┘  └─────────────────┘
```

### Stack Escolhida

| Camada | Tecnologia | Motivo |
|--------|-----------|--------|
| Backend | **PHP 8.3 + Laravel 11** | Requisito da vaga; ecosystem maduro, Reverb nativo |
| Frontend | **Next.js 14 + TypeScript** | SSR, App Router, performance |
| WebSocket | **Laravel Reverb** | WebSocket nativo do Laravel, sem dependência externa |
| Banco | **PostgreSQL 16** | ACID, suporte JSON, full-text search |
| Cache | **Redis 7** | Session, queue, cache multi-camada |
| Busca | **Elasticsearch 8** | Busca full-text em mensagens e usuários |
| Estilização | **Tailwind CSS** | Utility-first, mobile-first, dark mode |
| Animações | **Framer Motion** | Animações fluidas e acessíveis |
| Estado | **Zustand** | Gerenciamento de estado leve e tipado |

---

## ⚡ Setup Rápido (Docker)

### Pré-requisitos

- [Docker](https://docs.docker.com/get-docker/) >= 24
- [Docker Compose](https://docs.docker.com/compose/) >= 2.20

### 1. Clone o repositório

```bash
git clone https://github.com/seu-usuario/labzz-chat.git
cd labzz-chat
```

### 2. Inicie tudo com um comando

```bash
docker compose up -d --build
```

> Na primeira execução o Docker vai baixar as imagens (~5 min dependendo da conexão).

### 3. Configure o backend

```bash
# Gerar APP_KEY do Laravel
docker compose exec backend php artisan key:generate

# Rodar migrations e seeds (cria tabelas + usuários demo)
docker compose exec backend php artisan migrate --seed

# Criar índices Elasticsearch
docker compose exec backend php artisan app:create-search-indices
```

### 4. Acesse a aplicação

| Serviço | URL |
|---------|-----|
| 🌐 Frontend (chat) | http://localhost:3000 |
| 🔌 API Backend | http://localhost:8000/api |
| 📚 Swagger / Docs API | http://localhost:8000/api/documentation |
| 🔍 Elasticsearch | http://localhost:9200 |

### 5. Usuários de demonstração

| Email | Senha | 
|-------|-------|
| alice@labzz.com | password |
| bob@labzz.com | password |
| carol@labzz.com | password |

---

## 🛠 Setup Manual (sem Docker)

### Backend

```bash
cd backend

# Instalar dependências PHP
composer install

# Copiar .env
cp .env.example .env

# Editar .env com suas credenciais de banco, Redis e Elasticsearch
nano .env

# Gerar chave da aplicação
php artisan key:generate

# Rodar migrations
php artisan migrate --seed

# Iniciar servidor de desenvolvimento
php artisan serve

# Em outro terminal: iniciar WebSocket Reverb
php artisan reverb:start

# Em outro terminal: iniciar fila de jobs
php artisan queue:work
```

### Frontend

```bash
cd frontend

# Instalar dependências
npm install

# Copiar variáveis de ambiente
cp .env.local.example .env.local

# Iniciar servidor de desenvolvimento
npm run dev
```

---

## 📁 Estrutura do Projeto

```
labzz-chat/
├── docker-compose.yml           # Orquestração de todos os serviços
├── docker/
│   └── nginx/default.conf       # Configuração do reverse proxy
│
├── backend/                     # Laravel 11 (PHP 8.3)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/ # AuthController, UserController,
│   │   │   │                    # ConversationController, MessageController
│   │   │   ├── Requests/        # Form requests com validação
│   │   │   └── Resources/       # API Resources (transformação de dados)
│   │   ├── Models/              # User, Conversation, Message
│   │   ├── Events/              # MessageSent, TypingIndicator (WebSocket)
│   │   ├── Services/            # ElasticsearchService, TwoFactorService,
│   │   │                        # LlmService (bonus)
│   │   └── Policies/            # Autorização por política
│   ├── database/
│   │   ├── migrations/          # Estrutura completa do banco
│   │   └── seeders/             # Dados de demonstração
│   ├── routes/
│   │   ├── api.php              # Rotas REST da API
│   │   └── channels.php         # Canais WebSocket (autorização)
│   └── tests/
│       ├── Feature/Auth/        # Testes de autenticação
│       └── Feature/Chat/        # Testes de chat e mensagens
│
└── frontend/                    # Next.js 14 (TypeScript)
    └── src/
        ├── app/
        │   ├── auth/login/      # Página de login + 2FA
        │   ├── auth/register/   # Página de cadastro
        │   └── chat/            # Página principal do chat
        ├── components/
        │   ├── chat/
        │   │   ├── ConversationList.tsx   # Sidebar com conversas
        │   │   └── ChatWindow.tsx         # Janela principal de chat
        │   └── auth/                      # Componentes de autenticação
        ├── store/
        │   ├── authStore.ts     # Estado de autenticação (Zustand)
        │   └── chatStore.ts     # Estado do chat (Zustand)
        ├── lib/
        │   ├── api.ts           # Cliente HTTP (Axios)
        │   └── echo.ts          # Configuração WebSocket (Laravel Echo)
        └── types/index.ts       # Tipos TypeScript compartilhados
```

---

## 🔐 Funcionalidades de Segurança

### Autenticação
- **Laravel Sanctum** — tokens de API stateless
- **2FA (TOTP)** — Google Authenticator / Authy via `pragmarx/google2fa`
- Senhas criptografadas com **bcrypt** (rounds configurável)
- Tokens temporários para fluxo de 2FA (expiram em 10 min)

### Proteções
- **SQL Injection** — ORM Eloquent com bindings parametrizados
- **XSS** — escape automático no Blade + React DOM
- **CSRF** — tokens Sanctum + CORS configurado
- **Rate Limiting** — throttle nas rotas de autenticação
- Soft deletes para usuários e mensagens (preservação de dados)
- Dados sensíveis (secret 2FA) **criptografados** no banco

### Acessibilidade (WCAG 2.1)
- Atributos `aria-label`, `aria-live`, `aria-invalid` em todos os elementos interativos
- Suporte a navegação via teclado
- `role="log"` na lista de mensagens para screen readers
- `prefers-reduced-motion` respeitado no CSS

---

## ⚡ Performance

### Backend
- **Cache Redis** em conversas e mensagens (`Cache::remember`)
- **Paginação** em todas as listagens (50 mensagens / 20 conversas por página)
- **Eager loading** de relacionamentos (`with(['user', 'parent'])`)
- **Queue jobs** para indexação Elasticsearch e respostas LLM
- **Índices no banco** em colunas frequentemente consultadas

### Frontend
- **Code splitting** automático pelo Next.js App Router
- **Lazy loading** de componentes pesados
- **Zustand** — estado mínimo, sem re-renders desnecessários
- Assets otimizados com `next/image`

---

## 🧪 Testes

### Backend (PHPUnit)

```bash
cd backend

# Rodar todos os testes
php artisan test

# Com cobertura de código
php artisan test --coverage --min=80
```

Testes disponíveis:
- `AuthTest` — registro, login, logout, 2FA, validações
- `ChatTest` — criar conversa, enviar mensagem, paginação, autorização

### Frontend (Jest + Testing Library)

```bash
cd frontend

# Rodar testes
npm test

# Com coverage
npm test -- --coverage
```

### E2E (Playwright)

```bash
cd frontend
npx playwright install
npx playwright test
```

---

## 📡 API — Endpoints Principais

### Autenticação
| Método | Endpoint | Descrição |
|--------|----------|-----------|
| POST | `/api/auth/register` | Cadastro |
| POST | `/api/auth/login` | Login |
| POST | `/api/auth/logout` | Logout |
| GET  | `/api/auth/me` | Perfil autenticado |
| POST | `/api/auth/2fa/enable` | Ativar 2FA (gera QR) |
| POST | `/api/auth/2fa/confirm` | Confirmar ativação 2FA |
| POST | `/api/auth/2fa/verify` | Verificar código 2FA |

### Usuários
| Método | Endpoint | Descrição |
|--------|----------|-----------|
| GET  | `/api/users` | Listar usuários |
| GET  | `/api/users/search?q=termo` | Busca (Elasticsearch) |
| PUT  | `/api/users/me` | Atualizar perfil |
| POST | `/api/users/me/avatar` | Upload de avatar |
| PUT  | `/api/users/me/password` | Alterar senha |
| DELETE | `/api/users/me` | Excluir conta |

### Conversas & Mensagens
| Método | Endpoint | Descrição |
|--------|----------|-----------|
| GET  | `/api/conversations` | Listar conversas |
| POST | `/api/conversations` | Criar conversa |
| GET  | `/api/conversations/{id}/messages` | Listar mensagens (paginado) |
| POST | `/api/conversations/{id}/messages` | Enviar mensagem |
| PUT  | `/api/conversations/{id}/messages/{msgId}` | Editar mensagem |
| DELETE | `/api/conversations/{id}/messages/{msgId}` | Excluir mensagem |
| POST | `/api/conversations/{id}/typing` | Indicador de digitação |
| GET  | `/api/conversations/{id}/messages/search?q=termo` | Buscar mensagens |

📚 **Documentação completa:** `http://localhost:8000/api/documentation` (Swagger/OpenAPI)

---

## 🔌 WebSocket — Eventos em Tempo Real

Os canais utilizam **Laravel Reverb** com **Laravel Echo** no frontend.

| Canal | Tipo | Evento | Descrição |
|-------|------|--------|-----------|
| `conversation.{id}` | Presence | `message.sent` | Nova mensagem |
| `conversation.{id}` | Presence | `user.typing` | Usuário digitando |
| `App.Models.User.{id}` | Private | `MessageSent` | Notificação pessoal |

Os canais de presence retornam o perfil do usuário ao entrar, permitindo saber quem está online na conversa.

---

## 🌍 Internacionalização (i18n)

Suporte a três idiomas via `next-i18next`:

```
public/locales/
├── pt/common.json    # Português (padrão)
├── en/common.json    # English
└── es/common.json    # Español
```

O idioma é selecionado automaticamente pela preferência do usuário (campo `locale` no perfil).

---

## 🤖 Bônus: Integração com LLM

Para ativar respostas automáticas de IA:

1. Adicione sua chave OpenAI no `.env`:
   ```env
   OPENAI_API_KEY=sk-...
   OPENAI_MODEL=gpt-3.5-turbo
   ```

2. Ao enviar uma mensagem, inclua `"request_ai_response": true` no corpo da requisição.

3. O `LlmService` vai gerar uma resposta contextual com base no histórico da conversa.

---

## 📊 Variáveis de Ambiente

### Backend (`.env`)

| Variável | Padrão | Descrição |
|----------|--------|-----------|
| `DB_CONNECTION` | `pgsql` | Driver do banco |
| `REDIS_HOST` | `redis` | Host do Redis |
| `ELASTICSEARCH_HOST` | `elasticsearch` | Host do ES |
| `REVERB_HOST` | `reverb` | Host do WebSocket |
| `BROADCAST_DRIVER` | `reverb` | Driver de broadcast |
| `QUEUE_CONNECTION` | `redis` | Driver de filas |
| `OPENAI_API_KEY` | (vazio) | Chave da OpenAI (bonus) |

### Frontend (`.env.local`)

| Variável | Padrão | Descrição |
|----------|--------|-----------|
| `NEXT_PUBLIC_API_URL` | `http://localhost:8000/api` | URL da API |
| `NEXT_PUBLIC_WS_HOST` | `localhost` | Host WebSocket |
| `NEXT_PUBLIC_WS_PORT` | `8080` | Porta WebSocket |
| `NEXT_PUBLIC_REVERB_APP_KEY` | `labzz-key` | Chave do Reverb |

---

## 🐛 Troubleshooting

**Containers não sobem?**
```bash
docker compose logs -f
```

**Erro de permissão no storage?**
```bash
docker compose exec backend chmod -R 775 storage bootstrap/cache
```

**Frontend não conecta ao WebSocket?**
Verifique se `NEXT_PUBLIC_WS_HOST` e `NEXT_PUBLIC_REVERB_APP_KEY` no `.env.local` conferem com o backend.

**Elasticsearch não disponível?**
O ES demora ~30s para iniciar. Se necessário:
```bash
docker compose restart elasticsearch
```

---

## 👤 Autor

Desenvolvido como teste técnico para **Labzz/Toolzz** — vaga de Desenvolvedor Full Stack PHP.

> "Que seu código seja limpo, suas APIs sejam rápidas e suas UIs sejam impecáveis!" 💻🚀✨
