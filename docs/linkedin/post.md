# Post para o LinkedIn

## Arquivos

| Arquivo | Uso |
|---|---|
| `humanflow-uso.gif` | **O sistema sendo usado.** 1200×750, 31s em loop, 1,2 MB. Cursor, cliques e digitação reais — não é sequência de prints. |
| `carrossel/humanflow-01..11.png` | 11 slides 1200×1500 (4:5) para carrossel de imagens. |
| `telas/` | 23 telas cruas 2880×1800 (@2x), sem moldura — para reaproveitar. |

O formato 4:5 é o que mais ocupa altura no feed. O LinkedIn não mistura GIF e carrossel no mesmo post — escolha um ou faça posts separados.

### O que o GIF mostra

**Como Administrador:** login digitado, dashboard, busca de funcionário com debounce, perfil e aba de histórico, organograma, férias, modal de solicitação preenchido, calendário, avaliações, documentos, relatórios, auditoria e logout.

**Como Colaborador:** novo login e a mesma aplicação com o menu reduzido — avaliações, documentos, calendário e perfil. Fecha tentando abrir `/audit` na mão e sendo devolvido ao dashboard pelo guard.

O corte entre os dois é o argumento central: **é o mesmo sistema, e o RBAC muda o que existe na tela.** Funcionários, férias, relatórios e auditoria somem do menu, e a rota digitada direto é bloqueada.

---

## Texto sugerido

> Passei os últimos meses construindo um sistema de RH corporativo do zero — não um CRUD de tutorial, mas o tipo de aplicação que uma empresa usaria de verdade.
>
> **HumanFlow** cobre o ciclo do colaborador da admissão ao desligamento:
>
> → Organograma montado por recursão a partir da hierarquia real
> → Férias com saldo por período aquisitivo e aprovação em duas etapas (gestor → RH)
> → Avaliação 360° com nota ponderada por competência
> → Documentos versionados, com assinatura eletrônica e storage S3
> → Log de auditoria imutável, gravado automaticamente em todo CRUD
>
> O que me interessou não foi a quantidade de telas, e sim o que sustenta cada uma: Repository Pattern com contratos, Service Layer isolando regra de negócio do HTTP, DTOs readonly entre camadas, Policies para autorização por recurso e RBAC em quatro papéis.
>
> **Stack:** PHP 8.4 · Laravel 12 · Vue 3 + TypeScript · PostgreSQL 16 · Redis · Docker · Nginx · MinIO · GitHub Actions
>
> Um `docker compose up` sobe tudo com dados de demonstração.
>
> Código no repositório — comentários e críticas são muito bem-vindos.
>
> #laravel #vuejs #php #postgresql #docker #desenvolvimento #backend

---

## Notas

- Troque a última linha pelo link do repositório. O LinkedIn reduz o alcance de posts com link no corpo — considere pôr o link no primeiro comentário.
- Os três primeiros slides são os que aparecem antes do "ver mais". A capa e o Dashboard carregam o post.
- Se quiser encurtar o carrossel, os slides mais fortes são: capa (01), Dashboard (02), Organograma (04), Férias (06), Avaliações (08) e Arquitetura (11).
- Se publicar o GIF, vale abrir o texto pelo RBAC — é o trecho que diferencia o projeto de um CRUD. Sugestão de primeira linha: *"Mesmo sistema, dois perfis. Repare no menu quando o colaborador entra."*
- O GIF tem 31s e o feed autoplaya em loop. Os 8 primeiros segundos (login → dashboard → busca) precisam segurar sozinhos; o resto é para quem parou.
