# Development Roadmap

## 1. Phase Overview

Every phase requires explicit approval before starting the next phase.

| Phase | Title | Status | Key Deliverables |
|---|---|---|---|
| **1** | Requirements, Architecture & Environment Verification | **Completed (Approved)** | Planning docs (`docs/01`–`06`), decision register (`D-01`–`D-07`, `P-01`–`P-03`), environment verification |
| **2** | Laravel Project Initialization | **Completed (Approved)** | Laravel 12 scaffold (`a018dcf`), Git init, Composer/NPM deps (Tailwind v4, Vite, SortableJS, Pint, PHPUnit), `.env` setup |
| **3** | Database Foundation & Eloquent Models | **Completed (owner-verified)** | Migrations, `Project`/`Task` models, factories, `DemoDataSeeder`, fail-closed safety guard, 36/36 tests, development migrations, account privileges, and cross-database isolation verified on MySQL 8.4.13 |
| **4** | UI Design System & Base Layout | **Completed (verified; approval required before Phase 5)** | Tailwind v4 `@theme` tokens, Inter fallback stack, `layouts/app.blade.php`, reusable Blade components, responsive shell, focused UI tests |
| **5** | Project Management | **Completed (verified; approval required before Phase 6)** | `ProjectController`, `Store/UpdateProjectRequest`, project CRUD views, locked delete restriction, project selector navigation, 16 project-management feature tests, documentation, and quality-gate verification |
| **6** | Task Management | **Completed (verified; approval required before Phase 7)** | `TaskPriorityService` (create/delete/normalize), `TaskController`, `Store/UpdateTaskRequest`, task workspace/forms, empty states, 14 task-management tests, 4 priority-service tests, documentation, and quality-gate verification |
| **7** | Drag and Drop & Priority Management | **Completed (verified; approval required before Phase 8)** | `ReorderTasksRequest`, transaction-safe `TaskPriorityService::reorderTasks()`, `task-reorder.js` (SortableJS + keyboard Move Up/Down + rollback/reload), 13 reorder feature tests, documentation, and quality-gate verification |
| **8** | Security, Performance & Code Quality Review | **Completed (verified; approval required before Phase 9)** | Security acceptance audit, query/index review (`EXPLAIN` / `SHOW INDEX`), safe-error checks, dependency advisory scans, targeted regression tests, and Laravel Pint pass |
| **9** | Automated & Manual Testing | **Completed (verified within documented boundaries; approval required before Phase 10)** | Full MySQL PHPUnit suite, disposable browser workflow, two-tab stale recovery, independent-process concurrency probes, 1,000-task benchmark, security/quality gates, and completion report |
| **10** | README, Deployment Docs & ZIP Packaging | Pending; requires explicit Phase 9 approval | Custom `README.md`, deployment & shared-app security notes, `.env.example` check, decision on internal `docs/`, clean ZIP archive verified |

### Current refinement track

The following entries record the post-Phase-03 refinement work without changing the original phase history. Each future phase still requires explicit owner approval.

| Track | Status | Verified scope |
|---|---|---|
| **Phase 03 — Project-wise Workspace and All Tasks** | **Completed** | Dedicated project workspace routes, route-derived project membership, dynamic project navigation, All Tasks filters/pagination, description/details compatibility, and legacy route preservation |
| **Phase 04 — Final Security, Performance and Regression Testing** | **Completed within documented evidence boundaries** | Security review and live `419` checks, isolated MySQL concurrency probes, 1,000-task benchmarks, responsive browser verification, final quality gates, and documentation update |
| **Phase 05 — Final Documentation and Submission Package** | **Completed within documented evidence boundaries** | Reviewer README, reproducible installation review, validated source archive, final quality gates, and GitHub checkpoint |

## 2. Phase Dependencies

```mermaid
flowchart LR
    P1["Phase 1: Plan & Env"] --> P2["Phase 2: Init Laravel 12"]
    P2 --> P3["Phase 3: DB & Models"]
    P3 --> P4["Phase 4: UI System"]
    P4 --> P5["Phase 5: Projects"]
    P5 --> P6["Phase 6: Tasks"]
    P6 --> P7["Phase 7: Drag & Drop"]
    P7 --> P8["Phase 8: Security & Review"]
    P8 --> P9["Phase 9: Testing"]
    P9 --> P10["Phase 10: README & ZIP"]
```

## 3. Environment Blockers & Prerequisites Before Phase 2/3

1. **MySQL Server Service Verification (Host-Level Check Required)**:
   - Both `mysql` client and `mysqld` server (`8.4.13`) are installed.
   - However, Phase 1.1 confirmed the current shell runs in a **restricted execution environment** (`ps -p 1` shows `/home/naimul-islam/.gemini/bin/agy`, not systemd). Failed `systemctl` checks, empty `pgrep`/`ss`, missing `/run/mysqld`, and refused TCP `127.0.0.1:3306` connections inside this environment **do not prove MySQL is stopped on the Ubuntu host**.
   - **Host-level verification commands** (for the project owner to run in their Ubuntu terminal):
     ```bash
     sudo systemctl status mysql --no-pager
     sudo mysql -e "SELECT VERSION();"
     sudo ss -ltnp | grep 3306
     ```
   - **Authenticated connectivity**: Currently **unverified**; must be confirmed before Phase 3 migrations and MySQL integration tests. Do not reinstall MySQL solely due to sandbox isolation.
2. **PHP 8.3 Compatibility Strategy (Local Runtime: PHP 8.5.4)**:
   - Configure Phase 2 `composer.json` (preserving Laravel 12's config) with `"require": { "php": "^8.3" }` and `"config": { "platform": { "php": "8.3.0" } }`.
   - Do **not** use `--ignore-platform-reqs`. Run `composer check-platform-reqs` after installation.
   - Avoid PHP 8.4/8.5-only syntax.
   - Note: `config.platform.php` validates **dependency-resolution compatibility only**; plan a real PHP 8.3 runtime test before final submission if a PHP 8.3 environment is available.
3. **Network Access for Package Installation**:
   - Phase 2 requires access to Packagist (Composer) and npm registry (Vite, Tailwind CSS v4, SortableJS).
4. **Git Initialization**:
   - No Git repository exists yet. Initialize `git init` in Phase 2 only after approval; ensure `.env`, `vendor/`, and `node_modules/` are ignored.

## 4. Safe Phase 2 Laravel Initialization Strategy

Because `composer create-project` requires an empty target directory and `docs/` must be preserved:

1. Create a temporary staging folder (e.g., `.laravel-stage/`).
2. Run `composer create-project laravel/laravel:^12.0 .laravel-stage` to scaffold Laravel 12 explicitly without touching `docs/`.
3. Verify zero filename collisions between `.laravel-stage/` contents and existing workspace files (`docs/`).
4. Move all scaffold files—including dotfiles (`.env.example`, `.gitignore`, `.editorconfig`, etc.)—into `/home/naimul-islam/Desktop/Testing/` using non-overwriting moves.
5. Delete the empty `.laravel-stage/` directory.
6. Update `composer.json` to preserve Laravel's defaults while enforcing `"php": "^8.3"` and `"config": { "platform": { "php": "8.3.0" } }`; refresh/verify lock resolution and run `composer check-platform-reqs` (no `--ignore-platform-reqs`).
7. Install `sortablejs` via npm and confirm Vite + Tailwind CSS v4 are configured cleanly.
8. Initialize `git init` after approval and verify `.gitignore` excludes secrets and generated dependencies.

## 5. Decisions Status & Remaining Approvals

### Approved Decisions (Locked in Phase 1.1)

| ID | Decision | Locked Outcome |
|---|---|---|
| **D-01** | Duplicate project names | Disallowed (trimmed, validated + DB unique constraint, collation-consistent, self-update allowed, concurrent duplicates handled gracefully). |
| **D-02** | Duplicate task names | Allowed, including within the same project. |
| **D-03** | Task `updated_at` timestamps | Updated when final persisted priority changes; preserved when final priority is unchanged or during temporary shifts. |
| **D-04** | Default project selection | First created project (`id ASC`); empty state if zero projects; no silent fallback on invalid explicit `?project=`. |
| **D-05** | Non-JS reordering | Not required; drag-and-drop and keyboard Move Up / Move Down remain mandatory and share one backend path. |
| **D-06** | Internal planning docs | Keep `docs/` during development; review inclusion in ZIP during Phase 10. |
| **D-07** | Concurrent reorder conflict | Reject stale reorder requests (`HTTP 409 Conflict`) while retaining project-level `FOR UPDATE` locking. |

### Approved Implementation Details (Locked in Phase 2)

| ID | Decision | Locked Outcome |
|---|---|---|
| **P-01** | `projects.order_version` (`INT UNSIGNED NOT NULL DEFAULT 0`) | Approved for D-07 optimistic concurrency (to be implemented in Phase 3 migrations). |
| **P-02** | Database collation (`utf8mb4_unicode_ci`) | Approved for consistent `utf8mb4` storage and `projects.name` uniqueness semantics. |
| **P-03** | Invalid explicit `?project=` response | Approved as `HTTP 404 Not Found` (no silent fallback). |

## 6. Permanent Phase Completion Workflow

This workflow applies to every current and future phase:

1. Complete only the approved implementation scope.
2. Pass all mandatory automated tests, security checks, Laravel Pint, and relevant regression checks.
3. Update `README.md`, the technical documentation, and the phase completion report so implemented and planned work remain distinct.
4. Review the complete Git diff, verify that no credentials, environment secrets, or database dumps are tracked, and confirm the working tree is understood.
5. Create an emoji-prefixed Conventional Commit, such as `🧪 test: add MySQL integration coverage`.
6. Verify the authorized GitHub remote, push only a passing phase without force-pushing, and confirm the remote branch matches the local commit.
7. Confirm the working tree is clean, return the phase report, and wait for explicit approval before starting the next phase.

Existing commit history must not be rewritten solely to retrofit this convention.
