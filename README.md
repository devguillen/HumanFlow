# HumanFlow — Enterprise HR Management System

> Sistema SaaS de Gestão de Recursos Humanos de nível corporativo, construído com PHP 8.4 + Laravel 12 + Vue 3 + PostgreSQL + Docker.

---

## Visão Geral

HumanFlow é uma plataforma completa de RH projetada para demonstrar arquitetura de software corporativo moderno. O sistema cobre todo o ciclo de vida do colaborador — da admissão ao desligamento — com workflows de aprovação, avaliações 360°, gestão documental com assinatura eletrônica e dashboard executivo em tempo real.

---

## Stack Tecnológica

| Camada      | Tecnologia                           |
|-------------|--------------------------------------|
| Backend     | PHP 8.4 + Laravel 12 + Sanctum       |
| Frontend    | Vue 3 + Pinia + TailwindCSS + Vite   |
| Banco       | PostgreSQL 16                        |
| Cache/Queue | Redis 7.2                            |
| Storage     | MinIO (S3-compatible)                |
| Infra       | Docker + Docker Compose + Nginx      |
| Testes      | PestPHP + Vitest                     |
| CI/CD       | GitHub Actions                       |

---

## Arquitetura

```
HTTP Request
     │
     ▼
 Nginx (Reverse Proxy)
     │
     ├── /api/*  ──► PHP-FPM (Laravel 12)
     │                    │
     │              ForceJsonResponse Middleware
     │              Auth (Sanctum) Middleware
     │              EnsureCompanyAccess Middleware
     │                    │
     │               Controller (Api/V1/)
     │                    │
     │               Form Request (Validation)
     │                    │
     │               Policy (Authorization)
     │                    │
     │               Service Layer (Business Logic)
     │                    │
     │            ┌───────┴────────┐
     │            │                │
     │       Repository        Event Bus
     │       (Eloquent)     (Listeners/Jobs)
     │            │                │
     │          Model          Notifications
     │            │             (Email/DB)
     │       PostgreSQL
     │
     └── /*     ──► Vue 3 SPA (Vite / Nginx Static)
                         │
                    Vue Router
                         │
                     Pinia Store
                         │
                    Axios (API Client)
```

### Padrões Implementados

- **Repository Pattern**: `RepositoryInterface` + `BaseRepository` + implementações Eloquent
- **Service Layer**: toda regra de negócio encapsulada em Services injetados via DI
- **DTOs**: objetos imutáveis (`readonly class`) para transferência entre camadas
- **Form Requests**: validação declarativa em classes dedicadas
- **API Resources**: transformação da resposta desacoplada do Model
- **Policies**: autorização por recurso com RBAC via Spatie Permission
- **Events/Listeners**: comunicação desacoplada entre domínios (ex: férias aprovadas → email)
- **Audit Trait**: `HasAuditLog` registra automaticamente todo CRUD nos Models
- **Multi-tenant ready**: `company_id` em todas as entidades principais

---

## Módulos

| Módulo             | Funcionalidades                                                         |
|--------------------|-------------------------------------------------------------------------|
| **Dashboard**      | KPIs em tempo real, gráficos de headcount/turnover, alertas             |
| **Funcionários**   | CRUD completo, timeline, organograma, importação/exportação Excel       |
| **Departamentos**  | Hierarquia em árvore, org chart                                         |
| **Cargos**         | Níveis, faixas salariais, CBO                                           |
| **Férias**         | Saldo, solicitação, workflow 2-etapas, calendário, conflito de datas    |
| **Avaliações**     | Ciclos 360°, competências configuráveis, ranking, histórico             |
| **Documentos**     | Upload, versionamento, assinatura eletrônica interna, S3/MinIO          |
| **Workflow**       | Motor genérico configurável por tipo, multi-step, com delegação         |
| **Notificações**   | Email (Mailpit dev) + in-app, leitura, contagem de não lidas            |
| **Auditoria**      | Log imutável de todas as ações, filtros por usuário/entidade/período    |
| **RBAC**           | Admin / RH / Gestor / Colaborador, permissões granulares                |

---

## Pré-requisitos

- Docker 24+ e Docker Compose v2+
- Git

---

## Setup em 5 Minutos

```bash
# 1. Clone o repositório
git clone https://github.com/seu-usuario/humanflow.git
cd humanflow

# 2. Configure as variáveis de ambiente
cp .env.example .env

# 3. Suba os containers
docker compose up -d

# 4. Instale dependências do backend
docker compose exec php composer install --optimize-autoloader

# 5. Configure o Laravel
docker compose exec php php artisan key:generate
docker compose exec php php artisan migrate --seed

# 6. Instale dependências do frontend
docker compose exec frontend npm install

# 7. Acesse o sistema
# → Frontend: http://localhost
# → API:      http://localhost/api/v1
# → Mailpit:  http://localhost:8025
# → MinIO:    http://localhost:9001
```

### Contas de Acesso (Demo)

| Perfil        | E-mail                        | Senha          |
|---------------|-------------------------------|----------------|
| Administrador | admin@humanflow.com.br        | Password@123   |
| RH            | rh@humanflow.com.br           | Password@123   |
| Gestor        | gestor@humanflow.com.br       | Password@123   |
| Colaborador   | colaborador@humanflow.com.br  | Password@123   |

---

## Rotas da API (v1)

```
POST   /api/v1/auth/login
GET    /api/v1/auth/me
POST   /api/v1/auth/logout

GET    /api/v1/dashboard

GET    /api/v1/employees
POST   /api/v1/employees
GET    /api/v1/employees/org-chart
GET    /api/v1/employees/{uuid}
PUT    /api/v1/employees/{uuid}
POST   /api/v1/employees/{uuid}/terminate
GET    /api/v1/employees/{uuid}/history

GET    /api/v1/departments/tree
GET    /api/v1/departments
POST   /api/v1/departments

GET    /api/v1/vacations
POST   /api/v1/vacations
GET    /api/v1/vacations/calendar?year=&month=
GET    /api/v1/vacations/entitlements
POST   /api/v1/vacations/{uuid}/approve/manager
POST   /api/v1/vacations/{uuid}/approve/hr
POST   /api/v1/vacations/{uuid}/reject

GET    /api/v1/evaluations/cycles
POST   /api/v1/evaluations/cycles
GET    /api/v1/evaluations/cycles/{id}/summary
GET    /api/v1/evaluations
POST   /api/v1/evaluations/{uuid}/submit

GET    /api/v1/documents
POST   /api/v1/documents
GET    /api/v1/documents/{uuid}/download
POST   /api/v1/documents/{uuid}/sign
DELETE /api/v1/documents/{uuid}

GET    /api/v1/audit
GET    /api/v1/notifications
POST   /api/v1/notifications/mark-all-read
```

---

## Testes

```bash
# Backend — PestPHP
docker compose exec php php artisan test --parallel

# Com cobertura de código
docker compose exec php php artisan test --coverage --min=80

# Frontend — Vitest
docker compose exec frontend npm run test

# Lint (PHP)
docker compose exec php vendor/bin/pint --test

# Type check (TypeScript)
docker compose exec frontend npm run type-check
```

---

## Estrutura de Pastas

```
humanflow/
├── backend/                    # Laravel 12
│   ├── app/
│   │   ├── DTOs/               # Data Transfer Objects (readonly)
│   │   ├── Events/             # Domain events
│   │   ├── Exceptions/         # BusinessException, etc.
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/
│   │   │   ├── Middleware/
│   │   │   ├── Requests/       # Form Requests (validation)
│   │   │   └── Resources/      # API Resources (response transformation)
│   │   ├── Listeners/          # Event handlers (queued)
│   │   ├── Models/             # Eloquent models
│   │   ├── Notifications/      # Email + database notifications
│   │   ├── Policies/           # Authorization policies
│   │   ├── Providers/          # Service/Event providers
│   │   ├── Repositories/
│   │   │   ├── Contracts/      # Interfaces
│   │   │   └── Eloquent/       # Implementations
│   │   ├── Rules/              # Custom validation rules (CPF, etc.)
│   │   ├── Services/           # Business logic layer
│   │   └── Traits/             # HasAuditLog, etc.
│   ├── config/humanflow.php    # Domain configuration
│   ├── database/
│   │   ├── factories/          # Eloquent factories (testing)
│   │   ├── migrations/         # 14 migrations completas
│   │   └── seeders/            # Roles, permissions, demo data
│   ├── routes/api.php          # API routes v1
│   └── tests/                  # PestPHP feature + unit tests
│
├── frontend/                   # Vue 3 + Vite
│   └── src/
│       ├── api/                # Axios modules por recurso
│       ├── assets/css/         # TailwindCSS + custom utilities
│       ├── components/         # Componentes reutilizáveis
│       │   ├── charts/         # Chart.js (GrowthChart, HeadcountChart)
│       │   ├── dashboard/      # KpiCard, PendingActionItem
│       │   ├── employees/      # Avatar, StatusBadge, LevelBadge
│       │   ├── layout/         # Sidebar, Header, UserMenu
│       │   ├── notifications/  # NotificationsPanel
│       │   └── ui/             # Pagination, EmptyState, AlertBanner
│       ├── layouts/            # AppLayout
│       ├── router/             # Vue Router com guards
│       ├── stores/             # Pinia stores (auth, employees, dashboard)
│       ├── types/              # TypeScript interfaces
│       └── views/              # Páginas por módulo
│
├── docker/
│   ├── nginx/                  # nginx.conf + default.conf
│   ├── php/                    # Dockerfile PHP 8.4 + php.ini
│   └── postgres/               # init.sql (extensions)
│
├── .github/workflows/ci.yml    # GitHub Actions (test + build + security)
└── docker-compose.yml
```

---

## Decisões Técnicas

### Backend

| Decisão | Alternativa considerada | Motivo da escolha |
|---|---|---|
| Repository Pattern | Eloquent direto no controller | Testabilidade, troca de ORM, contratos claros |
| DTOs `readonly` | Arrays/Requests direto | Imutabilidade, type safety, autocompletion |
| Spatie Permission | ACL manual | Maturidade, cache nativo, guards múltiplos |
| `HasAuditLog` trait | Spatie ActivityLog | Controle total do schema, sem overhead extra |
| PostgreSQL | MySQL | Full-text search nativo, UUID gerado por DB, JSON avançado |
| Redis para cache/queue | Database driver | Performance em produção, pub/sub nativo |

### Frontend

| Decisão | Alternativa | Motivo |
|---|---|---|
| Pinia | Vuex | API moderna, TypeScript nativo, devtools melhores |
| TailwindCSS | Bootstrap/MUI | Utility-first = customização total sem conflitos |
| `@vueuse/core` | Implementação manual | Composables battle-tested (onClickOutside, useDark, etc.) |
| Axios interceptors | Fetch API | Interceptação centralizada de erros 401/422/429/500 |
| Code splitting por rota | Bundle único | Performance em produção (LCP) |

---

## Segurança (OWASP)

- [x] **A01 Broken Access Control** — Policies granulares + Gate::before para admin
- [x] **A02 Cryptographic Failures** — Bcrypt para senhas, SHA-256 para hashes de documentos
- [x] **A03 Injection** — Eloquent ORM com bindings parametrizados, validação de entrada
- [x] **A05 Security Misconfiguration** — Headers HTTP no Nginx, tokens expiráveis
- [x] **A07 Auth Failures** — Account lockout após 5 tentativas, tokens Sanctum com expiração
- [x] **A09 Logging/Monitoring** — Audit trail completo em todas as operações
- [x] **Rate Limiting** — 60 req/min geral, 5 req/min no login
- [x] **CORS** — Configurado via Sanctum stateful domains
- [x] **XSS** — DOMPurify no frontend, Content-Security-Policy no Nginx

---

## CI/CD Pipeline

```
push/PR → GitHub Actions
    ├── backend:  composer install → migrate → seed → pest --coverage --min=80 → pint
    ├── frontend: npm ci → type-check → lint → vitest → build
    ├── docker:   build PHP image → build frontend image → push GHCR
    └── security: trivy scan (CRITICAL/HIGH)
```

---

## Roadmap (Próximas Versões)

- [ ] PDF gerado server-side (DomPDF) — contratos, relatórios, avaliações
- [ ] Exportação Excel (Maatwebsite) — todos os módulos
- [ ] Integração ponto eletrônico
- [ ] Módulo de folha de pagamento
- [ ] App mobile (Capacitor)
- [ ] SSO (SAML 2.0 / OAuth 2.0)

---

## Contribuição

Este projeto é um portfólio profissional. Issues e PRs são bem-vindos para demonstração de colaboração em código aberto.

---

*Construído com foco em arquitetura corporativa, escalabilidade e manutenibilidade.*
