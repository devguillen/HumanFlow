# HumanFlow

Sistema de gestão de RH corporativo — funcionários, organograma, férias, avaliações 360°, documentos e auditoria, com painel administrativo e portal próprio do colaborador.

## Demonstração

![HumanFlow — o sistema em uso](docs/linkedin/humanflow-uso.gif)

### Painel administrativo

<table>
  <tr>
    <td><img src="docs/linkedin/telas/login.png" alt="Login" width="420"></td>
    <td><img src="docs/linkedin/telas/admin-dashboard.png" alt="Dashboard" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Login</sub></td>
    <td align="center"><sub>Dashboard — KPIs em cache Redis de 5 min</sub></td>
  </tr>
  <tr>
    <td><img src="docs/linkedin/telas/admin-employees.png" alt="Funcionários" width="420"></td>
    <td><img src="docs/linkedin/telas/admin-employee.png" alt="Perfil do funcionário" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Funcionários — busca com debounce e filtros</sub></td>
    <td align="center"><sub>Perfil — dados, vínculo e histórico de alterações</sub></td>
  </tr>
  <tr>
    <td><img src="docs/linkedin/telas/admin-orgchart.png" alt="Organograma" width="420"></td>
    <td><img src="docs/linkedin/telas/admin-departments.png" alt="Departamentos" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Organograma — árvore recursiva sobre manager_id</sub></td>
    <td align="center"><sub>Departamentos — hierarquia em árvore</sub></td>
  </tr>
  <tr>
    <td><img src="docs/linkedin/telas/admin-positions.png" alt="Cargos" width="420"></td>
    <td><img src="docs/linkedin/telas/admin-vacations.png" alt="Férias" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Cargos — níveis e faixas salariais</sub></td>
    <td align="center"><sub>Férias — workflow gestor → RH</sub></td>
  </tr>
  <tr>
    <td><img src="docs/linkedin/telas/admin-vac-modal.png" alt="Solicitação de férias" width="420"></td>
    <td><img src="docs/linkedin/telas/admin-vac-calendar.png" alt="Calendário de férias" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Solicitação — saldo por período aquisitivo</sub></td>
    <td align="center"><sub>Calendário — sobreposição de períodos do time</sub></td>
  </tr>
  <tr>
    <td><img src="docs/linkedin/telas/admin-evaluations.png" alt="Avaliações" width="420"></td>
    <td><img src="docs/linkedin/telas/admin-cycles.png" alt="Ciclos de avaliação" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Avaliações 360° — auto, gestor e pares</sub></td>
    <td align="center"><sub>Ciclos — competências configuráveis por ciclo</sub></td>
  </tr>
  <tr>
    <td><img src="docs/linkedin/telas/admin-documents.png" alt="Documentos" width="420"></td>
    <td><img src="docs/linkedin/telas/admin-audit.png" alt="Auditoria" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Documentos — validade, versão e assinatura</sub></td>
    <td align="center"><sub>Auditoria — log imutável de todo CRUD</sub></td>
  </tr>
  <tr>
    <td><img src="docs/linkedin/telas/admin-reports.png" alt="Relatórios" width="420"></td>
    <td><img src="docs/linkedin/telas/admin-settings.png" alt="Configurações" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Relatórios</sub></td>
    <td align="center"><sub>Configurações</sub></td>
  </tr>
</table>

### Portal do colaborador

Mesma aplicação, outro escopo: o menu encolhe e as rotas restritas são barradas no guard e na policy — não escondidas na interface.

<table>
  <tr>
    <td><img src="docs/linkedin/telas/employee-dashboard.png" alt="Dashboard do colaborador" width="420"></td>
    <td><img src="docs/linkedin/telas/employee-orgchart.png" alt="Organograma" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Dashboard — repare no menu, sem Funcionários, Férias, Relatórios e Auditoria</sub></td>
    <td align="center"><sub>Organograma</sub></td>
  </tr>
  <tr>
    <td><img src="docs/linkedin/telas/employee-evaluations.png" alt="Avaliações" width="420"></td>
    <td><img src="docs/linkedin/telas/employee-documents.png" alt="Documentos" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Minhas avaliações</sub></td>
    <td align="center"><sub>Documentos</sub></td>
  </tr>
  <tr>
    <td><img src="docs/linkedin/telas/employee-vac-calendar.png" alt="Calendário" width="420"></td>
    <td><img src="docs/linkedin/telas/employee-profile.png" alt="Perfil" width="420"></td>
  </tr>
  <tr>
    <td align="center"><sub>Calendário de férias</sub></td>
    <td align="center"><sub>Meu perfil</sub></td>
  </tr>
</table>

## Funcionalidades

- **Autenticação** — Sanctum com token expirável, bloqueio de conta após 5 tentativas, rate limit de 5 req/min no login
- **Funcionários** — CRUD completo, busca com debounce, filtros por departamento e status, histórico de alterações e desligamento
- **Organograma** — árvore recursiva construída a partir de `manager_id`, sem tabela auxiliar
- **Departamentos e Cargos** — hierarquia em árvore, níveis e faixas salariais
- **Férias** — saldo por período aquisitivo, em que o saldo é coluna gerada pelo PostgreSQL e não diverge do que a aplicação calcula; aprovação em duas etapas (gestor → RH) e calendário que expõe a sobreposição de períodos do time
- **Avaliações** — ciclos 360° com autoavaliação, gestor e pares; competências configuráveis por ciclo
- **Documentos** — versionamento com hash SHA-256, controle de validade e assinatura eletrônica sobre storage S3/MinIO
- **Auditoria** — log imutável gravado por um trait nos eventos do model: todo CRUD entra no log sem instrumentar controller por controller
- **RBAC** — 4 papéis e 34 permissões granulares aplicadas por Policy, com guard de rota no frontend
- **Portal do colaborador** — área própria separada do painel por permissão real, não por ocultar botão na tela

## Stack

**Backend** — PHP 8.4 · Laravel 12 · Sanctum · PostgreSQL 16 · Redis 7.2 · Spatie Permission · PestPHP

**Frontend** — Vue 3 · TypeScript · Vite · Tailwind CSS · Pinia · Vue Router · Chart.js · Axios

**Infra** — Docker Compose (Nginx, PHP-FPM, Postgres, Redis, MinIO, Mailpit) · GitHub Actions · Trivy

## Como rodar

```bash
cp .env.example .env
docker compose up -d
docker compose exec php composer install
docker compose exec php php artisan migrate --seed
docker compose exec php php artisan db:seed --class=DemoDataSeeder
```

- Frontend: http://localhost
- API: http://localhost/api/v1
- Mailpit: http://localhost:8025
- MinIO: http://localhost:9001

Contas de demonstração (senha `Password@123`):

| Perfil | E-mail |
|---|---|
| Administrador | `admin@humanflow.com.br` |
| RH | `rh@humanflow.com.br` |
| Gestor | `gestor@humanflow.com.br` |
| Colaborador | `colaborador@humanflow.com.br` |

## Testes

```bash
docker compose exec php php artisan test          # 204 testes, 452 asserções
docker compose exec php vendor/bin/pint --test    # lint (PSR-12)
```

204 testes automatizados no backend, entre unitários e de integração, cobrindo autenticação, CRUD de funcionários, departamentos, cargos, férias, avaliações, documentos, auditoria, dashboard, policies, services e regras de validação. O gate de cobertura de 80% está configurado no pipeline via Xdebug.

## Arquitetura

```
HTTP Request
     │
 Nginx (reverse proxy)
     │
     ├── /api/*  ──► PHP-FPM (Laravel 12)
     │                    │
     │              ForceJsonResponse → Sanctum → EnsureCompanyAccess
     │                    │
     │               Controller (Api/V1/)  →  Form Request (validação)
     │                    │
     │               Policy (autorização)
     │                    │
     │               Service (regra de negócio)
     │                    │
     │            ┌───────┴────────┐
     │       Repository        Event Bus
     │       (Eloquent)     (listeners em fila)
     │            │                │
     │        PostgreSQL      Notifications
     │
     └── /*     ──► Vue 3 SPA (Vite)
                         │
                    Vue Router (guards por permissão)
                         │
                    Pinia  →  Axios (interceptors 401/422/429/500)
```

**Padrões aplicados** — Repository Pattern com contratos, Service Layer separando regra de negócio do transporte HTTP, API Resources desacoplando a resposta do model, Policies por recurso, Events e Listeners em fila para comunicação entre domínios, e o trait `HasAuditLog` registrando todo CRUD. DTOs `readonly` e Form Requests estão aplicados no módulo de Funcionários, que serve de referência para os demais.

## Decisões técnicas

| Decisão | Alternativa considerada | Motivo |
|---|---|---|
| Repository Pattern | Eloquent direto no controller | Testabilidade, contratos claros |
| Saldo de férias como coluna gerada | Cálculo na aplicação | O banco garante que o saldo não diverge |
| `HasAuditLog` trait | Spatie ActivityLog | Controle total do schema, sem overhead extra |
| Spatie Permission | ACL manual | Maturidade, cache nativo, guards múltiplos |
| PostgreSQL | MySQL | Colunas geradas, UUID no banco, JSON avançado |
| Redis para cache e filas | Database driver | Performance e pub/sub nativo |
| Pinia | Vuex | API moderna e melhor suporte a TypeScript |
| Axios interceptors | Fetch API | Tratamento centralizado de 401/422/429/500 |

## Banco de dados

Schema PostgreSQL 16 versionado em migrations: 27 tabelas — funcionários, departamentos, cargos, períodos aquisitivos e férias, ciclos e avaliações, documentos e assinaturas, workflows de aprovação, log de auditoria, papéis e permissões — e 94 índices, 44 deles compostos, voltados a consultas por empresa e período.

## Segurança

- **Broken Access Control** — Policies por recurso, `Gate::before` para admin, escopo por empresa em middleware
- **Cryptographic Failures** — Bcrypt para senhas, SHA-256 para hash de documentos
- **Injection** — Eloquent com bindings parametrizados e validação de entrada
- **Auth Failures** — Bloqueio de conta após 5 tentativas, tokens Sanctum com expiração
- **Logging** — Trilha de auditoria imutável em todas as operações
- **Rate Limiting** — 60 req/min geral, 5 req/min no login
- **Security Misconfiguration** — Headers HTTP e CSP no Nginx

## CI/CD

```
push/PR → GitHub Actions
    ├── backend:  composer install → migrate → seed → pest --coverage --min=80 → pint
    ├── frontend: npm ci → lint → build
    ├── docker:   build das imagens → push GHCR
    └── security: trivy scan (CRITICAL/HIGH)
```

## Roadmap

- [ ] Ponderação da nota de avaliação pelo peso de cada competência (o peso já é validado e persistido, mas o cálculo ainda é média simples)
- [ ] `tsconfig.json` e type-check de fato no pipeline
- [ ] Testes de frontend com Vitest
- [ ] Exportação Excel e PDF gerado server-side
- [ ] Módulo de folha de pagamento
- [ ] SSO (SAML 2.0 / OAuth 2.0)

---

Projeto de portfólio. Issues e sugestões são bem-vindas.
