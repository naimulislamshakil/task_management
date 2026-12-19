# Task Manager

Task Manager is a Laravel application foundation for a shared project-and-task management tool. It is being developed for the Coalition Technologies PHP/Laravel Developer technical assessment, with MySQL as the required relational database.

> **Current state:** Phase 3 is fully accepted after owner verification of both isolated MySQL databases, migrations, schema constraints, account privileges, and cross-database isolation. Phase 4 has not started and requires explicit approval.

## Objectives

- Provide a simple project and task management experience.
- Keep task ordering deterministic and database-enforced.
- Use MySQL constraints, transactions, and dedicated accounts to protect data integrity.
- Build the application incrementally with a documented acceptance gate for every phase.

## Implemented in Phase 3

- MySQL migrations for `projects` and `tasks`.
- Unique project names and unique `(project_id, priority)` task ordering.
- `ON DELETE RESTRICT` foreign key from `tasks.project_id` to `projects.id`.
- `Project` and `Task` Eloquent models with relationships, casts, and mass-assignment protection.
- Deterministic model factories for database tests.
- Idempotent `DemoDataSeeder`, restricted to local and testing environments.
- Fail-closed MySQL test safety guard that verifies environment, driver, schema, and authenticated account before database setup.
- MySQL integration tests for schema, constraints, relationships, seeding, and mass-assignment behavior.
- Technical documentation and a Phase 3 acceptance report.

### Planned functionality

Project CRUD, task CRUD, task-priority services, drag-and-drop reordering, the responsive UI design system, and browser-facing workflows are planned for Phases 4–7. They are not implemented in the current Phase 3 commit.

## Technology stack

| Area | Technology |
|---|---|
| Backend | PHP 8.3+ and Laravel 12 |
| Database | MySQL 8.x, InnoDB, `utf8mb4_unicode_ci` |
| Views and styles | Blade and Tailwind CSS v4 |
| Frontend | Vanilla JavaScript, Vite, SortableJS |
| Testing | PHPUnit 11, Laravel testing utilities, MySQL integration tests |
| Code quality | Laravel Pint |

## System requirements

- PHP `8.3+` with the extensions required by Laravel and PHPUnit.
- Composer 2.x.
- MySQL 8.x with TCP access on `127.0.0.1:3306`.
- Node.js 20+ and npm.
- Two pre-created, isolated MySQL schemas and dedicated accounts:
  - Development schema: `task_manager`; account: `task_manager`
  - Testing schema: `task_manager_test`; account: `task_manager_test`

The application does not create, recreate, or alter database accounts. Use the owner-approved existing accounts and credentials.

## Architecture

The project follows Laravel’s native MVC structure with small, explicit layers:

```text
HTTP / Blade UI (planned in Phases 4–7)
        |
Controllers and Form Requests (planned)
        |
Eloquent Models + domain services (models implemented in Phase 3)
        |
MySQL migrations, constraints, transactions, and dedicated accounts
```

Phase 3 contains migrations, models, factories, seeders, and database-focused tests. Controllers, Form Requests, priority services, and UI components remain planned work. No repository abstraction, API platform, or unnecessary framework layer has been introduced.

## Database design

The schema uses InnoDB and `utf8mb4_unicode_ci` on both business tables.

| Table | Important columns and constraints |
|---|---|
| `projects` | `id` BIGINT UNSIGNED primary key; unique `name`; `order_version` INT UNSIGNED default `0`; timestamps |
| `tasks` | `id` BIGINT UNSIGNED primary key; required `project_id`; `name`; unsigned `priority`; timestamps; unique `(project_id, priority)` |

Relationship:

```text
projects 1 ──────────── * tasks
             tasks.project_id → projects.id (ON DELETE RESTRICT)
```

The composite task index also supplies the leading `project_id` index needed by the foreign key, so no redundant single-column `project_id` index is created.

## Installation

Clone the repository, then install the PHP and JavaScript dependencies:

```bash
composer install
npm install
```

Create local environment files from the tracked, secret-free examples:

```bash
cp .env.example .env
cp .env.testing.example .env.testing
php artisan key:generate
php artisan key:generate --env=testing
```

Set the existing owner-approved database credentials in the ignored `.env` and `.env.testing` files. Never commit those files or paste their values into project documentation.

### Local credential exception

For this assessment’s local-only setup, the owner may retain an existing weak or shared database credential for development/testing compatibility. The actual value is intentionally omitted and must never be committed or documented. Production requires strong, unique, rotated credentials for each account, with separate runtime and migration privileges.

## Database migrations

Run development migrations forward only:

```bash
php artisan config:clear
php artisan migrate:status
php artisan migrate
php artisan migrate:status
```

For optional local demo data:

```bash
php artisan db:seed --class=DemoDataSeeder
```

The test database is protected by `Tests\Support\DatabaseSafetyGuard`. Do not point tests at the development schema, SQLite, or an administrator account.

## Development server

The Laravel and Vite development processes can be started with the project script:

```bash
composer run dev
```

For a backend-only server:

```bash
php artisan serve
```

## Frontend build

Build production assets with:

```bash
npm run build
```

Run Vite in watch mode with:

```bash
npm run dev
```

## Automated testing and quality checks

MySQL is mandatory for database integration tests; SQLite is intentionally not used.

```bash
php artisan config:clear
php artisan test
vendor/bin/pint --test
composer validate --strict
composer check-platform-reqs
npm run build
```

The owner-verified Phase 3 host run passed **36 tests, 0 failures, 0 skips, and 130 assertions** against MySQL 8.4.13 in `task_manager_test`. The full breakdown and the separate sandbox checks are recorded in [`docs/07-phase-3-completion-report.md`](docs/07-phase-3-completion-report.md).

## Security considerations

- `.env`, `.env.testing`, dependency directories, build output, and database dump extensions are ignored by Git.
- Tracked environment examples contain placeholders only.
- Database tests fail closed unless they use the testing environment, MySQL, `task_manager_test`, and the dedicated `task_manager_test` account.
- Project names are protected by a database unique constraint.
- Task priorities are protected by a composite unique constraint.
- The task foreign key uses `ON DELETE RESTRICT`.
- Authentication and user-level authorization are outside this assessment’s scope. This is a shared task manager and must not be exposed publicly without external authentication or network-level access controls.
- The local weak/shared credential exception is not valid for production. Production must use `APP_DEBUG=false`, strong distinct secrets, a dedicated least-privilege runtime account, protected secrets, HTTPS, and an approved deployment process.

## Current development status

| Phase | Status |
|---|---|
| 1. Requirements, architecture, and environment verification | Completed and approved |
| 2. Laravel project initialization | Completed and approved |
| 3. Database foundation and Eloquent models | Completed and owner-verified; Phase 4 pending explicit approval |
| 4. UI design system and base layout | Pending explicit Phase 3 approval |
| 5. Project management | Planned |
| 6. Task management | Planned |
| 7. Drag-and-drop and priority management | Planned |
| 8. Security, performance, and code quality review | Planned |
| 9. Automated and manual application testing | Planned |
| 10. README, deployment documentation, and packaging | Planned |

## Development roadmap

Each phase has an approved scope and must pass its acceptance gates before the next phase begins:

1. Complete the approved implementation.
2. Pass automated tests, security checks, Pint, and relevant regression checks.
3. Update this README, technical documentation, and the phase report.
4. Review the complete Git diff and verify that no secrets or database dumps are tracked.
5. Create an emoji-prefixed Conventional Commit, for example `🧪 test: add MySQL integration coverage`.
6. Verify the authorized remote, push only a passing phase, and confirm the remote branch matches the local commit.
7. Confirm a clean working tree, return the phase report, and wait for explicit approval.

Existing commit history is not rewritten to retrofit this convention.

## Production deployment

Production deployment is not applicable to the current Phase 3 foundation and is planned for the final delivery phase. Before any future deployment, the approved process must include:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

The deployment environment must provide production-only secrets outside Git, `APP_ENV=production`, `APP_DEBUG=false`, a least-privilege runtime database account, backups, HTTPS, external authentication or network access control, and a reviewed rollback plan. Do not use the testing account or expose the shared application without those controls.

## Documentation

- [Requirements](docs/01-requirements.md)
- [Architecture](docs/02-architecture.md)
- [Database design](docs/03-database-design.md)
- [UI/UX guidelines](docs/04-ui-ux-guidelines.md)
- [Security and testing strategy](docs/05-security-and-testing.md)
- [Development roadmap](docs/06-development-roadmap.md)
- [Phase 3 completion report](docs/07-phase-3-completion-report.md)

## Author

- Maintainer: [naimulislamshakil](https://github.com/naimulislamshakil)
- Repository: [task_management](https://github.com/naimulislamshakil/task_management)
