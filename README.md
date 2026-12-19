# Task Manager

Task Management web application built with **Laravel 12**, **MySQL 8**, **Blade**, **Tailwind CSS v4**, **Vanilla JavaScript**, and **SortableJS** for the Coalition Technologies PHP/Laravel Developer technical assessment.

## Current Status

**Phase 3 — Database Foundation, Eloquent Models & MySQL Integration Testing (acceptance recorded; 36/36 tests and schema checks owner-verified on MySQL 8.4.13 `task_manager_test`; development DB `task_manager` migration/isolation verification requires host execution because this sandbox cannot authenticate to the configured MySQL endpoint).**

Business modules (controllers, Form Requests, priority service, UI design system, and drag-and-drop reordering) are scheduled for Phases 4–7.

See [`docs/07-phase-3-completion-report.md`](docs/07-phase-3-completion-report.md) for the complete acceptance record and host-only development database verification commands.

## Development Database Setup

1. Create two isolated MySQL 8 databases (`task_manager` and `task_manager_test`) using `utf8mb4` / `utf8mb4_unicode_ci` with separate dedicated accounts (`task_manager` and `task_manager_test`) scoped strictly to their own schemas.
2. Copy `.env.example` to `.env` and `.env.testing.example` to `.env.testing`, then set the distinct local credentials and generate application keys:
   ```bash
   php artisan key:generate
   php artisan key:generate --env=testing
   ```
3. Run forward migrations against development:
   ```bash
   php artisan migrate
   php artisan migrate:status
   ```
4. Optionally seed sample data in local development only:
   ```bash
   php artisan db:seed --class=DemoDataSeeder
   ```

## Testing

MySQL is mandatory for database integration tests (SQLite is not used). Tests fail closed via `Tests\Support\DatabaseSafetyGuard` unless connected to `task_manager_test` with the dedicated `task_manager_test` account.

```bash
php artisan config:clear
php artisan test
vendor/bin/pint --test
```

## Security Notice

Authentication and user-level authorization are outside the scope of this assessment. The completed application operates as a shared task manager and must not be exposed publicly without external access protection.

## Documentation

Complete installation, deployment, and submission instructions will be finalized in **Phase 10**.
