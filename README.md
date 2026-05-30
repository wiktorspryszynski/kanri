# Kinri

A small task manager built with **Symfony 7** and **Doctrine ORM**.

Each logged-in user sees only tasks assigned to them. Detail, edit, and delete are restricted to the assignee. Tasks support a title, done flag, and optional assignee.

## Stack

- PHP 8.2+
- Symfony 7.4 (Framework, Form, Security, Validator, Twig)
- Doctrine ORM + PostgreSQL (Docker)
- AssetMapper + Stimulus (CSRF on login)
- PHPUnit (dev)

## Prerequisites

- [PHP](https://www.php.net/) 8.2+ with common extensions (`ctype`, `iconv`, `pdo_pgsql`)
- [Composer](https://getcomposer.org/)
- [Docker](https://www.docker.com/) (for PostgreSQL)
- [Symfony CLI](https://symfony.com/download) (recommended for `symfony serve`)

## Getting started

### 1. Install dependencies

```bash
composer install
```

### 2. Configure environment

Copy or edit `.env` so `DATABASE_URL` points at the Docker Postgres port:

```
DATABASE_URL="postgresql://app:!ChangeMe!@127.0.0.1:5434/app?serverVersion=16&charset=utf8"
```

Port **5434** is used because host `5432` may already be taken by another project (see `compose.override.yaml`).

Set `APP_SECRET` in `.env` if it is empty (any random string for local dev).

### 3. Start the database

```bash
docker compose up -d
```

### 4. Run migrations

```bash
php bin/console doctrine:migrations:migrate
```

### 5. Create dev users and set passwords

There is no signup flow. Add users to the `"user"` table (e.g. via Beekeeper or `psql`), then hash passwords:

```bash
php bin/console app:hash-dev-passwords
```

This sets **every** user’s password to `dev` (hashed). Run it again after a DB reset.

Example dev accounts:

| Email | Password |
|-------|----------|
| `alice@example.com` | `dev` |
| `bob@example.com` | `dev` |

When creating tasks, pick an assignee so the task appears on that user’s list. Unassigned tasks are not shown to anyone.

### 6. Run the app

```bash
symfony serve
```

Open [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login).

## Features

- **Authentication** — session-based login/logout; `/tasks` requires `ROLE_USER`
- **Task CRUD** — list, detail, create, edit, delete (with CSRF on delete)
- **My tasks** — list filtered by logged-in assignee (`TaskRepository::findByAssignee`)
- **Ownership checks** — detail/edit/delete require assignee match (`findTaskOr404`, `denyUnlessAssignee`)
- **Validation** — entity-level `Assert` constraints on `Task.title`, `User.email`, `User.name`

## Request flow

```
HTTP request
  → Firewall (config/packages/security.yaml)
  → access_control
  → Controller
  → Repository
  → Doctrine ORM
  → PostgreSQL
```

Forms use `TaskType` + `handleRequest()`; `isValid()` runs entity constraints before `persist`/`flush`.

## Project layout

```
src/
  Controller/     TaskController, SecurityController
  Entity/         Task, User
  Form/           TaskType
  Repository/     TaskRepository, UserRepository
  Command/        app:hash-dev-passwords
templates/
  task/           index, details, form, delete confirmation
  security/       login
config/packages/  security.yaml, doctrine, csrf, …
migrations/       Doctrine schema
```

## Useful commands

```bash
# Dev server
symfony serve

# Database
docker compose up -d
php bin/console doctrine:migrations:migrate
php bin/console doctrine:schema:validate

# Dev passwords (after DB reset)
php bin/console app:hash-dev-passwords

# Tests
php bin/phpunit
```

## Local dev notes

- **Postgres (Beekeeper / client):** host `127.0.0.1`, port `5434`, user `app`, password `!ChangeMe!`, database `app`
- **User table name:** Postgres table is `"user"` (quoted) — see `#[ORM\Table(name: '"user"')]` on the entity
- **Symfony CLI + Docker:** the CLI may inject `DATABASE_URL` from Compose; keep `compose.override.yaml` ports aligned with `.env`
- **After PHP or Docker changes:** restart `symfony serve`
- **Already logged in?** `/login` redirects to `/tasks`. Use `/logout` or clear cookies to sign in as another user

## Roadmap

### Phase 1 — Symfony basics

- [x] Task CRUD, entities, login, validation
- [x] My tasks — filter list by assignee
- [x] Ownership checks — detail/edit/delete scoped to assignee
- [ ] Deeper validation (surface Assert errors; optional `UniqueEntity`)
- [ ] PHPUnit — one `WebTestCase` (login or invalid task form)
- [ ] Bootstrap 5 CDN in `base.html.twig`

### Phase 1.5 — Cursor

Tooling and workflow practice alongside Phase 1 — can be done in parallel.

- [ ] Scoped prompts — @-mentions on controller/entity/form; review diffs before accepting
- [ ] Front-end subagent — dedicated agent/rule for Twig, Bootstrap CDN, templates (`templates/**`)
- [ ] Optional — second rule file for validation (`globs: src/Entity/**`)

### Phase 2 — Workspaces (future)

Shared teams: Alice sees Bob's tasks if they belong to the same workspace; users in other workspaces stay isolated.

- [ ] Workspace entity — Task belongs to one workspace
- [ ] Membership — User ↔ Workspace (ManyToMany)
- [ ] Scoped list — tasks in user's workspace(s), not assignee-only
- [ ] Access rules — workspace membership instead of assignee-only checks
- [ ] UI — workspace on create; optional switcher in nav

## License

Proprietary — personal learning project.
