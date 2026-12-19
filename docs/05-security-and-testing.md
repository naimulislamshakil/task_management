# Security & Testing Strategy

## 1. Security Requirements & Controls

Security is a mandatory acceptance gate for every implementation phase.

| Threat / Area | Planned Control |
|---|---|
| **CSRF** | Laravel `web` middleware CSRF verification on all state-changing forms; `X-CSRF-TOKEN` header read from `<meta name="csrf-token">` in `fetch()` calls. |
| **XSS** | Default Blade `{{ ... }}` output escaping everywhere. Zero `{!! ... !!}` on user-supplied data. Task/project names rendered safely via `textContent` in JS updates (never `innerHTML` interpolation). |
| **SQL Injection** | Eloquent ORM and parameterized query bindings exclusively. `CASE WHEN` bindings in `TaskPriorityService` use `?` placeholders—no string interpolation of IDs or names. |
| **Mass Assignment** | Explicit `$fillable` allowlists on `Project` (`name`) and `Task` (`name`). Task `project_id` and `priority` are assigned explicitly by trusted application code; future forms pass `$request->validated()` only, with `UpdateTaskRequest` excluding protected task attributes. |
| **Invalid Input** | Dedicated Form Requests with strict type, length (`max:255`), trimming, uniqueness (`Rule::unique` on `projects.name` with self-ignore on update — D-01), existence (`exists:projects,id`), and distinct integer IDs. |
| **Concurrent Duplicate Creation & Stale Overwrites** | Handle MySQL duplicate-key (`1062`) on `projects_name_unique` cleanly as validation feedback (D-01). Reject stale reorder payloads with `HTTP 409 Conflict` (D-07) using `projects.order_version` (P-01) inside the pessimistic `FOR UPDATE` transaction. |
| **Cross-Project Manipulation** | Reorder endpoint bound to `/projects/{project}/tasks/reorder`. Locked query loads only tasks with `project_id = $project->id` and enforces exact set equality. |
| **Invalid Reorder Payloads** | Reject empty, duplicate, missing, non-integer, negative, unknown, or extra task IDs with HTTP `422` and full rollback. |
| **Referential Integrity & Data Loss** | `ON DELETE RESTRICT` FK on `tasks.project_id`, locked emptiness check before project deletion, and explicit confirmation dialogs for deletes. |
| **Transactions & Rollback** | All priority mutations run inside `DB::transaction(..., 3)`. Any error rolls back completely. |
| **Safe Exception Handling** | `APP_DEBUG=false` guidance for production; generic user-facing error messages; no SQL, secrets, or stack traces returned in HTTP/JSON responses. |
| **Secrets & Config** | `.env` excluded from Git and ZIP submission; `.env.example` contains placeholders only; zero hardcoded credentials. |

### Shared Access Disclaimer (Authentication Out of Scope)

> This application **does not implement authentication, login, or role-based access control**. Project selection is a UI/data-filtering feature, **not** an authorization boundary. The application functions as a shared task manager and **must not be exposed to the public internet** without external authentication or network-level access controls.

This disclaimer will be repeated prominently in the final `README.md`.

## 2. Testing Strategy

Testing combines fast unit/feature tests with **mandatory MySQL integration tests** for database-specific guarantees.

### 2.1 Project Management (`tests/Feature/ProjectManagementTest.php`)

- List projects and render empty state when none exist.
- Create project with valid name; verify trimmed DB persistence and flash feedback.
- Reject empty, whitespace-only, and `>255`-char project names.
- **Reject duplicate project names** (including leading/trailing whitespace and collation-equivalent case variants — D-01).
- **Allow updating a project while retaining its own name** (no false uniqueness conflict — D-01), while still rejecting collisions with another project's name.
- Delete an empty project successfully.
- Reject deletion of a project containing tasks (row remains intact, friendly error shown).
- **Deterministic default project selection**: `/` with no `?project=` selects the first created project (`id ASC` — D-04).
- Project selector navigation on `/` preserves the selected project in `?project=` and defaults to the first-created project. The selected project's tasks are now rendered by the Phase 6 workspace; task reordering remains deferred to Phase 7.
- **Invalid explicit `?project=` parameter** (non-numeric, nonexistent, or deleted) does **not** silently fall back to another project (D-04).

### 2.5 Phase 5 verified results

`ProjectManagementTest` contains 16 MySQL-backed feature tests covering:

- successful trimmed creation, whitespace-only rejection, maximum-length rejection, case/accent-equivalent duplicate rejection, and self-update;
- duplicate insert/update races converted to safe validation feedback;
- deterministic listing order, empty-state actions, empty-project deletion, task-containing project protection, and data preservation;
- implicit route binding with `404` responses for unknown and malformed project identifiers;
- state-changing routes in the `web` middleware group with Blade CSRF tokens;
- first-project default selection, explicit selection, invalid selection `404` behavior, and accessible form/confirmation semantics.

The complete Phase 5 suite passed **58 tests and 215 assertions** against the isolated MySQL testing database. The PHPUnit test harness intentionally bypasses Laravel's CSRF middleware for feature requests; CSRF acceptance was therefore verified through route middleware inspection and rendered hidden tokens, while production requests continue to use the `web` middleware group.

Project deletion is protected at two layers: application code locks the selected project row and checks for tasks inside a transaction, while the MySQL foreign key retains `ON DELETE RESTRICT` as defense in depth. No test or implementation path recreates databases, changes accounts, or targets the development database for destructive setup.

### 2.2 Task Management (`tests/Feature/TaskManagementTest.php`)

- Create task under valid project; verify automatic assignment to priority `1` (first task) and `N + 1` (subsequent tasks).
- **Accept duplicate task names** within the same project and across projects (D-02).
- Reject task creation with missing, non-integer, or non-existent `project_id`.
- Reject empty, whitespace-only, and `>255`-char task names.
- Verify `created_at` and `updated_at` timestamps are populated.
- Edit task name without altering `priority` or `project_id` (including attempted mass-assignment tampering).
- Delete first, middle, and last tasks; verify remaining tasks normalize sequentially to `1..N` with zero gaps.
- **Timestamp precision on delete (D-03)**: verify shifted tasks (`priority > deleted`) update `updated_at`, while unaffected tasks (`priority < deleted`) preserve their original `updated_at`.
- Verify independent priority sequences across multiple projects.

### 2.6 Phase 6 verified results

Phase 6 added **14** MySQL-backed task-management tests and **4** MySQL-backed `TaskPriorityService` tests. They cover:

- trimmed task creation, required existing-project validation, empty/overlong names, timestamps, duplicate names, project-scoped priority allocation, and per-project `order_version` changes;
- the parent-project `FOR UPDATE` lock in the creation path, protected task edits, attempted project/priority/version tampering, and unchanged project version during name edits;
- first/middle/last deletion behavior, collision-free normalization to `1..N`, timestamp preservation for unaffected rows, timestamp updates for shifted rows, cross-project isolation, rollback, and version lifecycle;
- route-model-binding `404` responses, `web` middleware assignment, CSRF tokens, no-task empty state, task timestamps, and accessible edit/delete actions.

The complete Phase 6 suite passed **76 tests and 309 assertions** against the isolated MySQL testing database. The tests verify the parent-row locking path used to serialize same-project priority allocation; no drag-and-drop, reorder endpoint, or multi-tab stale-order behavior was added because those are Phase 7 requirements.

Task mutations do not accept client-provided `priority` or `order_version`. Only `TaskPriorityService` assigns priorities and increments the project version. Failed service mutations roll back the task, normalization, and version changes together.

### 2.3 Priority Reordering (`tests/Feature/TaskReorderingTest.php` & `tests/Unit/TaskPriorityServiceTest.php`)

- Valid reorder persists exact `1..N` order in DB and returns `200` JSON.
- No-op reorder (same order) succeeds cleanly without altering priorities, `updated_at` (D-03), or `order_version` (P-01).
- Swap adjacent tasks (`1 ↔ 2`), move last to first, move first to last.
- **Timestamp preservation on reorder (D-03)**: tasks whose final priority changes update `updated_at`; tasks whose final priority stays unchanged preserve `updated_at` (temporary Phase 1 shift does not touch timestamps).
- **Stale reorder conflict rejection (D-07)**: submitting an outdated expected version returns `HTTP 409 Conflict` with zero mutation.
- **Version consistency (P-01)**: `order_version` starts at `0`, increments on successful task creation, deletion, and effective reorder; does **not** increment on task name edits, project name edits, no-op reorders, or failed/rolled-back transactions.
- Reordering Project A does not alter Project B's priorities.
- Reject duplicate task IDs (`422`), missing task IDs (`422`), extra/unknown task IDs (`422`), non-integer/empty payloads (`422`).
- Reject cross-project task IDs (`422`) with zero mutation to either project.
- Verify transaction rollback leaves original priorities and version intact when a failure occurs mid-operation.

### 2.4 MySQL Integration Tests (`tests/Feature/MySqlConcurrencyAndConstraintsTest.php`)

Executed against a real **MySQL 8.x** test database (never skipped in favor of SQLite):

- Direct DB test confirming `ON DELETE RESTRICT` blocks deleting a parent project with tasks.
- Direct DB test confirming `UNIQUE (name)` on `projects` rejects duplicate names (including collation-equivalent case variants — D-01) and that concurrent duplicate project creation is handled gracefully without `500` errors.
- Direct DB test confirming `UNIQUE (project_id, priority)` rejects duplicate priority within the same project while allowing identical priorities across different projects.
- Confirm `SHOW INDEX FROM tasks` shows no redundant single-column index on `project_id`.
- Verify two-phase reorder executes with zero intermediate duplicate-key violations (`1062`) and leaves unchanged rows' `updated_at` intact.
- Verify `ORDER BY priority ASC` deletion normalization executes cleanly in MySQL 8.4 and updates `updated_at` only on shifted rows.
- Test concurrent/overlapping priority-sensitive operations (simultaneous creates, deletes, and reorders within the same project, including **two concurrent reorder requests using the same version**) verifying final state is always strictly sequential `1..N`, stale reorder receives `409 Conflict`, and no lost updates or unhandled deadlocks occur.

## 3. Manual UI, Responsiveness & Accessibility Checklist (Phase 9)

- Desktop (`1280px+`), tablet (`768px`), and mobile (`375px`) layouts render cleanly without overflow or overlapping controls.
- Drag-and-drop reorder works with mouse and touch handles; persists across full page reload.
- Keyboard-only workflow: Tab navigation, visible focus rings, Move Up / Move Down buttons reorder tasks, Enter/Escape operate confirmation dialogs.
- Forced server error (e.g., simulated `500`/`422`) displays error banner and restores authoritative task order.
- **Browser recovery after `HTTP 409 Conflict` (D-07)**: opening two tabs, reordering in Tab A, then attempting to reorder in stale Tab B displays a conflict notice and reloads Tab A's authoritative order (and updated version).
- Inline validation messages appear clearly for invalid inputs and disappear after correction.
- Empty states render accurately for zero projects and empty projects.
- No JavaScript console errors or failed asset loads.

## 4. Code Quality Gates

- `vendor/bin/pint --test` passes with zero formatting violations.
- `php artisan test` passes (including MySQL integration suite).
- Manual security review confirms no leftover debug helpers (`dd`, `dump`, `console.log`), hardcoded secrets, or unescaped Blade output.

## 5. Phase 3 Database Test Isolation Guard

- `phpunit.xml` removes default SQLite overrides; MySQL is mandatory for database integration tests.
- `.env.testing` (ignored by Git) targets `task_manager_test` using dedicated account `task_manager_test`; `.env.testing.example` (tracked) contains safe placeholders only.
- `tests/Support/DatabaseSafetyGuard.php` fails closed before any destructive setup when:
  - configuration is cached (`config:cache`),
  - `APP_ENV !== 'testing'`,
  - default connection or driver is not `mysql`,
  - configured database or username is not `task_manager_test`,
  - live `SELECT DATABASE()` is not `task_manager_test`,
  - live `CURRENT_USER()` is not `task_manager_test@127.0.0.1` or `task_manager_test@localhost`.
- `tests/Support/MySqlDatabaseTestCase.php` invokes `DatabaseSafetyGuard::assertSafeApplication($this->app)` inside `setUpTraits()` **strictly before** `RefreshDatabase` runs migrations or transactions.
- Unit guard tests (`tests/Unit/Database/DatabaseSafetyGuardTest.php`) verify every rejection path without executing destructive SQL.

### Owner-Verified Phase 3 Test Results (MySQL 8.4.13 on Ubuntu Host)

- **Environment**: `task_manager_test` authenticated as `task_manager_test@127.0.0.1` (`DatabaseSafetyGuard` passed, fresh migrate / rollback / re-migrate passed, schema/index/FK inspection passed).
- **PHPUnit summary**: **36 passed, 0 failed, 0 skipped, 130 assertions (0.96s)**.
  - `DatabaseSafetyGuardTest`: `8/8`
  - `ApplicationBootTest`: `1/1`
  - `DatabaseConstraintsTest`: `8/8`
  - `DatabaseSchemaTest`: `5/5`
  - `DemoDataSeederTest`: `3/3`
  - `ProjectModelTest`: `7/7`
  - `TaskModelTest`: `4/4`
- **Development DB verification**: owner-verified on the Ubuntu host with MySQL `8.4.13`, `task_manager` authenticated as `task_manager@127.0.0.1` over TCP `127.0.0.1:3306`. Laravel PDO connectivity, configuration cache clearing, schema-scoped account privileges, migration repository creation, both table migrations, and final migration status passed. Both migrations executed in batch `1`; cross-database access from either dedicated account was rejected with expected `ERROR 1044 (42000)`.

### Local credential exception

The owner-verified local assessment setup may retain an existing weak or shared database credential for development/testing compatibility. Its value is intentionally omitted. This exception is local-only and must never be copied to production; production requires strong, distinct, rotated credentials and separate least-privilege runtime/migration accounts.

## Phase 7 Verified Security and Testing Results

### Automated verification

The Phase 7 implementation was verified sandbox-side against the isolated MySQL testing database protected by `DatabaseSafetyGuard`:

- `php artisan test`: **89 passed, 0 failed, 0 skipped, 384 assertions**.
- `TaskReorderingTest`: 13 tests covering effective and no-op reorders, stale conflicts, duplicate/missing/unknown/cross-project IDs, timestamp behavior, project isolation, overflow protection, rollback, route binding, middleware, CSRF markup, and accessible workspace semantics.
- The service locks the parent project before task rows, validates the exact project-scoped permutation, uses collision-free two-phase updates, increments `order_version` only for effective success, and rolls back all writes on failure.
- Dynamic task content remains escaped, the reorder endpoint remains inside Laravel's `web` middleware group, and browser requests must provide the existing CSRF token.

### Concurrency boundary

The stale-version conflict path was verified with deterministic sequential requests using an outdated `order_version`; the expected `409` response made no database mutation. The parent-row `FOR UPDATE` path and transaction rollback are exercised by the MySQL-backed tests. No genuine multi-process or multi-tab timing test is claimed as executed in this sandbox, so that remains a later manual/regression limitation rather than fabricated evidence.

### Manual browser boundary

Sandbox-executed read-only browser checks confirmed the workspace has no horizontal overflow, the project form exposes named controls and CSRF markup, and the browser console reported no warnings or errors. The development database contained no projects at the time of inspection, so no development data was created solely to demonstrate a drag gesture. Persisted task-row drag and keyboard interaction therefore remains unclaimed by manual browser evidence; the rendered semantics and backend behavior are covered by the automated suite.

### Sensitive-data review

The Phase 7 change set adds no credentials, environment files, application keys, private tokens, database dumps, or debug helpers. Existing local weak/shared database credentials remain an undocumented local-only exception; production must use strong, distinct credentials and least-privilege accounts.
