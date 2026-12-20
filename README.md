# Task Manager

Task Manager is a Laravel 12 application for organizing projects and their tasks. It uses MySQL-backed integrity rules, transaction-safe priority ordering, a responsive Blade interface, and accessible Board/List workflows.

## Features

- Project CRUD with duplicate-name protection and safe deletion restrictions.
- Project-specific workspaces and an All Tasks view with bounded filtering and pagination.
- Task creation, editing, deletion, optional descriptions, status management, and task details.
- Four statuses: Incomplete, Assigned, Paused, and Completed.
- Kanban Board and List views with drag-and-drop and keyboard ordering.
- Collision-safe project-wide priorities with optimistic `order_version` conflict handling.
- Global task search with bounded, read-only results.
- Responsive sidebar, top bar, mobile overlay, accessible menus, focus management, and CSRF-protected mutations.

## Technology stack

| Area | Technology |
|---|---|
| Backend | PHP `^8.3`, Laravel `^12.0` |
| Database | MySQL 8.x, InnoDB, `utf8mb4_unicode_ci` |
| UI | Blade, Tailwind CSS v4, Vanilla JavaScript |
| Build tooling | Vite `7.3.8`, Laravel Vite plugin |
| Interaction | SortableJS `^1.15.7` |
| Testing | PHPUnit 11, Laravel testing utilities, MySQL integration tests |
| Quality | Laravel Pint |

The lockfiles are authoritative for resolved package versions. Vite 7 requires Node.js `^20.19.0` or `>=22.12.0`; use a compatible npm release with that Node version.

## Requirements

- PHP 8.3 or newer with the extensions required by Laravel and PHPUnit.
- Composer 2.x.
- MySQL 8.x reachable at `127.0.0.1:3306`.
- Node.js `^20.19.0` or `>=22.12.0`, plus npm.
- Two existing, isolated MySQL schemas and dedicated accounts:
  - Development: `task_manager` / `task_manager`
  - Testing: `task_manager_test` / `task_manager_test`

The application does not create databases or accounts. Configure the owner-approved accounts and credentials outside Git.

## Installation

```bash
git clone https://github.com/naimulislamshakil/task_management.git
cd task_management
composer install
npm ci
```

Create local environment files from the tracked, secret-free templates:

```bash
cp .env.example .env
cp .env.testing.example .env.testing
php artisan key:generate
php artisan key:generate --env=testing
```

Set the existing development and testing database credentials in the ignored `.env` and `.env.testing` files. Never commit these files or include their values in documentation.

## Environment configuration

The development environment uses MySQL with:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=task_manager
DB_USERNAME=task_manager
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci
```

The testing environment must use the separate `task_manager_test` schema and `task_manager_test` account. The `DatabaseSafetyGuard` rejects SQLite, the development schema, the development account, cached configuration, and unexpected database identities.

For this assessment, a weak/shared credential may exist in the local-only setup. Its value is intentionally not documented. Production requires strong, unique, rotated credentials and separate least-privilege accounts.

## Database migrations

Run migrations forward against the configured development database only after verifying the connection and credentials:

```bash
php artisan config:clear
php artisan migrate:status
php artisan migrate
php artisan migrate:status
```

Optional local demo data:

```bash
php artisan db:seed --class=DemoDataSeeder
```

Never run `migrate:fresh`, `migrate:reset`, or `migrate:refresh` against the development database. Tests use the isolated testing database and must never be pointed at SQLite or an administrator account.

## Running the application

Start the Laravel server:

```bash
php artisan serve
```

In a second terminal, build or watch frontend assets:

```bash
npm run build
# or
npm run dev
```

The repository also retains Laravel’s combined development script:

```bash
composer run dev
```

## Using the application

1. Create a project from Projects.
2. Open its workspace from the project navigation.
3. Create tasks from the workspace or a Kanban column, choosing a status and optional description.
4. Use Board for four status columns or List for the complete priority sequence.
5. Drag a task card or use its keyboard controls to reorder it. Filtered List views intentionally disable reordering.
6. Select a task title/card to open details, then edit its title, description, or status.
7. Use the top-bar search to find tasks across projects; selecting a result opens its project workspace.

## Testing and quality checks

The test suite requires MySQL and the isolated testing configuration:

```bash
php artisan config:clear
php artisan test
vendor/bin/pint --test
composer validate --strict
composer check-platform-reqs
composer audit --no-interaction
npm audit --audit-level=high
npm run build
```

The final implementation verification passed **151 tests, 851 assertions, 0 failures, and 0 skipped**. It ran on PHP 8.5.4 against the isolated MySQL testing database. Composer’s PHP 8.3 platform configuration passed, but no PHP 8.3 executable was available; actual PHP 8.3 execution is therefore unverified.

## Security and deployment limitations

- Laravel web middleware and CSRF tokens protect mutations; live tokenless mutation probes returned HTTP 419.
- Blade output is escaped, search results use safe DOM text APIs, and task/project fields are explicitly validated and assigned.
- MySQL foreign keys, unique indexes, transactions, parent-row locks, and stale `order_version` checks protect task integrity.
- Authentication and user-level authorization are intentionally outside this assessment’s scope. Do not expose the shared application publicly without external authentication or network-level access controls.
- Production must use `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, protected secrets, strong distinct credentials, a least-privilege runtime account, backups, and a reviewed rollback plan.

## Troubleshooting

### Database connection fails

Confirm MySQL is running, the configured host/port are reachable, the schema exists, and the account has only the intended schema privileges. Run `php artisan config:clear` after changing environment values. Do not copy development credentials into `.env.testing`.

### Tests reject the database

Read the `DatabaseSafetyGuard` failure. Tests require `APP_ENV=testing`, MySQL, `task_manager_test`, and the dedicated testing account. Do not bypass the guard with `--env` or `--ignore-platform-reqs`.

### Frontend assets are missing

Use a supported Node version, run `npm ci`, then run `npm run build`. Remove only generated local artifacts if a stale Vite hot-file is directing the app to an unavailable development server.

## Project status and documentation

Phase 04 security, performance, and regression work is complete within the documented evidence boundary. Phase 05 final documentation and submission packaging are complete within the documented verification boundary; no new application feature work was added.

Detailed requirements, architecture decisions, database design, security evidence, and phase reports are available in [`docs/`](docs/), including the [Phase 04 report](docs/15-phase-4-security-performance-regression-report.md).

## Author

- Maintainer: [naimulislamshakil](https://github.com/naimulislamshakil)
- Repository: [task_management](https://github.com/naimulislamshakil/task_management)
