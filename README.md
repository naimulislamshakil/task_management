# Task Manager

Task Manager is a Laravel application foundation for a shared project-and-task management tool. It is being developed for the Coalition Technologies PHP/Laravel Developer technical assessment, with MySQL as the required relational database.

> **Current state:** Phase 04 final security, performance, and regression verification is complete within the documented evidence boundary. Dedicated project workspaces, dynamic project navigation, the All Tasks workspace, project-scoped creation, Board/List views, Kanban and keyboard reordering, status filtering, descriptions, task details, global search, stale-order recovery, security checks, independent MySQL concurrency probes, and bounded benchmarks are implemented and verified. Phase 05 has not started and requires explicit owner approval.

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

## Implemented in Phase 4

- Tailwind CSS v4 `@theme` tokens for the approved palette, typography, radius, and subtle elevation.
- Responsive `layouts/app.blade.php` shell with CSRF metadata, Vite assets, accessible navigation, main landmark, flash region, and confirmation dialog mount.
- Reusable `alert`, `confirm-dialog`, `empty-state`, and `form-error` Blade components.
- Small vanilla JavaScript behaviors for dismissible alerts, native confirmation dialogs, project-selector navigation hooks, and submit guards.
- Responsive welcome workspace view with the approved centered container, touch-sized controls, focus states, and no horizontal overflow at the available browser viewport.
- Focused UI tests covering the shell, flash alert semantics, error alert semantics, and empty-state action slot.

## Implemented in Phase 5

- `ProjectController` with deterministic project listing, create/edit/update flows, locked safe deletion, and friendly flash feedback.
- `StoreProjectRequest` and `UpdateProjectRequest` with trimmed names, non-empty/max-length rules, MySQL-collation-aware uniqueness validation, self-update support, and safe concurrent duplicate handling.
- Project CRUD routes and responsive Blade views for listing, creating, editing, and deleting projects.
- Empty states, field-level validation semantics, native delete confirmation, CSRF-protected forms, and route-model-binding `404` behavior.
- Workspace project selector navigation with first-created-project defaulting and `404` responses for invalid explicit project IDs.
- MySQL integration coverage for project CRUD, duplicate-name races, deletion protection, rollback/data preservation, selection behavior, and accessible view semantics.

## Implemented in Phase 6

- `TaskController` with task creation, editing, and deletion routes following Laravel route-model-binding conventions.
- `StoreTaskRequest` and `UpdateTaskRequest` with trimmed names, required existing-project validation, 255-character limits, and protected project/priority attributes during edits.
- Reusable `TaskPriorityService` with parent-project `FOR UPDATE` locking, append-only priority allocation, project-scoped `order_version` increments, collision-free deletion normalization, and transaction rollback.
- Responsive task workspace UI with task creation, priority badges, escaped names, timestamps, edit/delete controls, CSRF protection, accessible validation feedback, and distinct no-task/no-project states.
- MySQL-backed feature and service tests for project-scoped priorities, duplicate task names, timestamp preservation, rollback, cross-project isolation, invalid identifiers, middleware, and accessible task actions.

## Implemented in Phase 7

- `ReorderTasksRequest` validates a non-empty, distinct integer task-ID list and the required project `order_version`.
- `TaskPriorityService::reorderTasks()` locks the project and task rows, validates the exact project-scoped permutation, short-circuits no-op requests, performs collision-free two-phase priority updates, preserves unchanged timestamps, and increments `order_version` exactly once for an effective reorder.
- Stale versions return a safe `409 Conflict`; malformed, missing, unknown, or cross-project task IDs return safe `422` responses without mutation.
- The task workspace now provides a dedicated SortableJS drag handle, keyboard-accessible Move Up / Move Down controls, live-region announcements, disabled in-flight controls, and rollback/reload recovery for failed or stale requests.
- Phase 7 MySQL-backed tests cover effective and no-op reorders, stale conflicts, exact-set validation, cross-project isolation, timestamp behavior, overflow guards, rollback, route binding, middleware, CSRF markup, and accessible reorder semantics.

## Implemented in Phase 8

- Audited CSRF middleware and rendered tokens, Blade escaping, DOM text sinks, parameterized query usage, validation, mass-assignment allowlists, project scoping, stale conflicts, safe error responses, production debug guidance, and tracked-sensitive paths.
- Audited parent-project locking, lock ordering, transaction retries, composite indexes, foreign-key restriction, contiguous priorities, timestamp rules, `order_version`, rollback, isolation, and unsigned bounds.
- Verified representative MySQL plans with `EXPLAIN` and `SHOW INDEX`; measured the workspace request at two SELECT queries with no task N+1 pattern.
- Added regression coverage for bounded workspace query count and generic HTTP 500 responses when debug is disabled.
- Ran Composer and npm dependency advisory scans with no reported vulnerabilities. No schema, account, authentication, authorization, API, or frontend feature changes were added.

## Implemented in Phase 9

- Ran the complete MySQL-backed PHPUnit regression suite and all mandatory quality/security gates.
- Verified the persisted browser workflow in a disposable `APP_ENV=testing` server using only `task_manager_test`: project/task creation, drag reorder, reload persistence, keyboard movement, focus/live announcements, task editing, deletion normalization, failed-request recovery, and stale-order recovery across two tabs.
- Ran genuine independent-process MySQL concurrency probes for reorder/reorder, create/reorder, delete/reorder, and create/project-delete scenarios with final priority-integrity checks.
- Benchmarked a 1,000-task project and recorded page query counts, reorder/delete timings, memory deltas, and `EXPLAIN ANALYZE` output without claiming unmeasured thresholds.
- Confirmed the available runtime is PHP 8.5.4; PHP 8.3 runtime execution remains explicitly deferred because no PHP 8.3 binary is installed.

### UI redesign checkpoint (Tasks 01–09)

- Completed the Jira-inspired responsive application shell with reusable sidebar and top bar components, desktop sidebar collapse, mobile overlay behavior, accessible Settings navigation, and the Local Workspace avatar menu.
- Redesigned the Projects listing as a responsive table with task counts, workspace links, preserved Edit/Delete actions, confirmation behavior, and a clean empty state.
- Redesigned the Create Project and Edit Project pages with consistent breadcrumbs, headings, responsive white form cards, Jira-blue accents, and the existing shared form contracts.
- These UI changes are presentation-only: no database schema, backend logic, routes, authentication, or dependencies were added for the redesign.

### Kanban workflow and task list redesign checkpoint (Group 04, Tasks 29–31)

- Redesigned the List view as a responsive, accessible table with drag handles, priorities, statuses, timestamps, existing keyboard controls, and preserved CRUD/CSRF contracts.
- Added an allowlisted status filter for Incomplete, Assigned, Paused, and Completed tasks. Filtered views preserve global priority numbers and disable drag-and-drop and keyboard reordering until All statuses is selected.
- Preserved Kanban behavior, project isolation, safe redirects, escaped task content, empty states, and page-level overflow protections.
- This checkpoint does not add global search, schema changes, authentication, or authorization.

### Global task search checkpoint (Group 05, Tasks 32–34)

- Added a read-only, parameterized global task search endpoint with trimmed input, a 100-character limit, deterministic ordering, a 20-result cap, and safe empty-query handling.
- Connected the existing top-bar search field to a debounced, keyboard-accessible result menu with loading, empty, error, outside-click, Escape, stale-response, and safe DOM-rendering behavior.
- Search results show the task name, project name, status, and project context, then navigate to the existing project workspace without creating a task-details page or changing data.

### Security, performance, and final regression checkpoint (Group 06, Tasks 35–38)

- Verified mutation CSRF middleware registration and real no-token HTTP `419` responses for representative project, task, reorder, and Kanban mutations.
- Composer and npm security audits reported no advisories. Sensitive-file, credential, debug-helper, PHP syntax, JavaScript syntax, Pint, Composer, build, and diff checks passed.
- Verified independent-process MySQL serialization for competing reorder, create, delete, and project-deletion operations. Final project priorities remained unique and contiguous in each completed scenario.
- Benchmarked Board, List, Search, and Kanban movement against an isolated 1,000-task fixture. The measurements and the non-covered `EXPLAIN` plan are recorded in [`docs/14-phase-6-security-performance-final-report.md`](docs/14-phase-6-security-performance-final-report.md).
- Browser verification covered CRUD, all four task statuses, Board/List ordering, search, stale-version recovery, sidebar/mobile behavior, dropdowns, focus restoration, and exact 375/768/1024/1440 viewport metrics. A responsive screenshot artifact was unavailable, so the DOM and viewport measurements are the authoritative evidence.

### Phase 04 final security, performance, and regression audit

- Added and verified dedicated project workspace routes (`GET/POST /projects/{project}/tasks`) while preserving the legacy workspace and `POST /tasks` contracts.
- Added dynamic project sidebar navigation and an All Tasks workspace with validated project/status filters, deterministic ordering, bounded 20-row pagination, safe project selection, and no global reordering controls.
- Re-ran security review, live tokenless mutation checks, Composer/npm audits, independent MySQL concurrency scenarios, and a fresh 1,000-task benchmark. No confirmed security defect was found.
- Current benchmark observations: dedicated Board `682.87 ms`/3 queries, dedicated List `234.25 ms`/3 queries, All Tasks `16.13 ms`/4 queries, Search `13.90 ms`/2 queries, Details `5.94 ms`/2 queries, and Kanban movement `777.52 ms`/1,006 queries.
- Responsive browser checks passed at `375px`, `768px`, `1024px`, `1280px`, and `1440px` with no page-level overflow. Screenshot retention was unavailable; DOM and geometry measurements are recorded in the Phase 04 report.

### Planned functionality

Real PHP 8.3 runtime execution and final packaging remain deferred or planned for later approved phases. They are not represented as implemented here. The available runtime was PHP 8.5.4; Composer platform checks passed, but that does not prove execution on PHP 8.3.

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
HTTP / Blade UI (implemented through Phase 7)
        |
ProjectController + TaskController + project/task Form Requests
        |
Eloquent Models + TaskPriorityService
        |
MySQL migrations, constraints, transactions, and dedicated accounts
```

Phases 3–7 contain migrations, models, factories, seeders, database tests, the base Blade shell, reusable UI components, project/task controllers and requests, project/task views, project-selector navigation, the reusable task priority service, and the JSON reorder endpoint. No repository abstraction, API platform, or unnecessary framework layer has been introduced.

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

The final verification run for the accumulated implementation and refinement changes passed **151 tests, 0 failures, 0 skipped, and 851 assertions** against the isolated MySQL testing database. Browser, concurrency, performance, security, and runtime boundaries are recorded in [`docs/13-phase-9-completion-report.md`](docs/13-phase-9-completion-report.md), [`docs/14-phase-6-security-performance-final-report.md`](docs/14-phase-6-security-performance-final-report.md), and [`docs/15-phase-4-security-performance-regression-report.md`](docs/15-phase-4-security-performance-regression-report.md).

## Security considerations

- `.env`, `.env.testing`, dependency directories, build output, and database dump extensions are ignored by Git.
- Tracked environment examples contain placeholders only.
- Database tests fail closed unless they use the testing environment, MySQL, `task_manager_test`, and the dedicated `task_manager_test` account.
- Project names are trimmed, validated against the MySQL collation, protected by a database unique constraint, and handled safely when a concurrent duplicate race reaches the insert/update.
- Project deletion runs in a transaction with a `FOR UPDATE` project-row lock, rejects projects containing tasks, and never cascade-deletes tasks.
- Task creation and deletion lock the parent project row before priority-sensitive work, preventing same-project priority races while allowing independent projects to proceed separately.
- Task deletion uses a collision-free temporary priority band, updates timestamps only for tasks whose final priority changes, increments `order_version` once on success, and rolls back all changes on failure.
- Task priorities are protected by a composite unique constraint.
- The task foreign key uses `ON DELETE RESTRICT`.
- Composer and npm dependency advisory scans reported no known vulnerabilities at audit time.
- A live disposable testing server returned HTTP `419` for representative mutation requests without CSRF tokens; in-process PHPUnit requests intentionally bypass Laravel's CSRF middleware and are not used as runtime enforcement evidence.
- Search results are rendered through safe DOM text APIs and the endpoint is read-only; no task or project data is mutated by search.
- The final audit found no tracked credentials, environment files, application keys, database dumps, debug helpers, or dependency advisories.
- Representative MySQL `EXPLAIN` and `SHOW INDEX` checks use the approved primary and composite indexes; the workspace query-count regression test prevents a task N+1 regression.
- Authentication and user-level authorization are outside this assessment’s scope. This is a shared task manager and must not be exposed publicly without external authentication or network-level access controls.
- The local weak/shared credential exception is not valid for production. Production must use `APP_DEBUG=false`, strong distinct secrets, a dedicated least-privilege runtime account, protected secrets, HTTPS, and an approved deployment process.

## Current development status

| Phase | Status |
|---|---|
| 1. Requirements, architecture, and environment verification | Completed and approved |
| 2. Laravel project initialization | Completed and approved |
| 3. Database foundation and Eloquent models | Completed and owner-verified |
| 4. UI design system and base layout | Completed and verified |
| 5. Project management | Completed and verified |
| 6. Task management | Completed and verified; Phase 7 approved and implemented |
| 7. Drag-and-drop and priority management | Completed and verified; Phase 8 approved and implemented |
| 8. Security, performance, and code quality review | Completed and verified; Phase 9 approved and implemented |
| 9. Automated and manual application testing | Completed and verified within documented boundaries; Groups 05–06 closed; Phase 10 pending explicit approval |
| 10. README, deployment documentation, and packaging | Planned |
| Phase 04 refinement audit | Completed and verified within documented boundaries; Phase 05 requires explicit approval |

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

Production deployment is not applicable to the current assessment state and is planned for the final delivery phase. Before any future deployment, the approved process must include:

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
- [Phase 4 completion report](docs/08-phase-4-completion-report.md)
- [Phase 5 completion report](docs/09-phase-5-completion-report.md)
- [Phase 6 completion report](docs/10-phase-6-completion-report.md)
- [Phase 7 completion report](docs/11-phase-7-completion-report.md)
- [Phase 8 security, performance, and code-quality review](docs/12-phase-8-security-performance-review.md)
- [Phase 9 completion report](docs/13-phase-9-completion-report.md)
- [Group 06 security, performance, and final regression report](docs/14-phase-6-security-performance-final-report.md)
- [Phase 04 final security, performance, and regression report](docs/15-phase-4-security-performance-regression-report.md)

## Author

- Maintainer: [naimulislamshakil](https://github.com/naimulislamshakil)
- Repository: [task_management](https://github.com/naimulislamshakil/task_management)
