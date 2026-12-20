# Application Architecture

## 1. Architectural Style

The application follows **Laravel 12's native MVC architecture** with minimal, pragmatic layering:

- **Controllers** stay thin: bind models, invoke Form Requests, delegate priority-sensitive work to `TaskPriorityService`, and return views, redirects, or minimal JSON responses (for reorder requests).
- **Form Requests** own all input validation, normalization (e.g., trimming strings), and clean error messages.
- **Eloquent Models** define relationships, `$fillable` mass-assignment allowlists, and casts.
- **Service (`TaskPriorityService`)** centralizes all priority assignment, deletion normalization, and collision-free reordering inside database transactions with consistent locking.
- **Blade Components** encapsulate reusable UI primitives (buttons, alerts, dialogs, form inputs, empty states).

Explicitly avoided: repository pattern, unnecessary interfaces, DTO frameworks, microservices, event-sourcing, and standalone API scaffolding.

## 2. Architecture Decision Register

### Approved Decisions

| ID | Decision | Status | Summary |
|---|---|---|---|
| **D-01** | Duplicate project names | **Approved** | Disallowed. Trim before validation & persistence; enforce via server-side `Rule::unique` + DB `UNIQUE` constraint using matching MySQL collation; allow self-update; handle concurrent duplicates gracefully. |
| **D-02** | Duplicate task names | **Approved** | Allowed, including within the same project. No unique constraint on `tasks.name`. |
| **D-03** | Task `updated_at` timestamps | **Approved** | Update `updated_at` whenever final persisted priority changes (drag reorder, keyboard reorder, delete normalization). Preserve `updated_at` when final priority is unchanged. Temporary in-transaction shifts must not alter `updated_at`. |
| **D-04** | Default project selection | **Approved** | Default to first created project (`ORDER BY id ASC`). Show empty state when zero projects exist. Do not silently fall back when an explicit `?project=` ID is invalid. |
| **D-05** | Non-JS reordering | **Approved** | Not required. Drag-and-drop and keyboard Move Up / Move Down remain mandatory and share the exact same server-side reorder logic. |
| **D-06** | Internal planning docs | **Approved** | Keep `docs/` during development. Review inclusion in final submission ZIP during Phase 10. |
| **D-07** | Concurrent reorder conflict | **Approved** | Reject stale reorder requests (`HTTP 409 Conflict`) so older browser state cannot overwrite newer task order. Retain project-level pessimistic locking (`FOR UPDATE`). |

### Approved Implementation Details (Locked in Phase 2)

| ID | Decision | Status | Summary |
|---|---|---|---|
| **P-01** | `projects.order_version` (`INT UNSIGNED NOT NULL DEFAULT 0`) | **Approved** | Optimistic concurrency version column on `projects` checked inside the `FOR UPDATE` lock. Increments on successful create, delete, and effective reorder; unchanged on edits, no-op reorders, and rollbacks. |
| **P-02** | Database collation (`utf8mb4_unicode_ci`) | **Approved** | Use `utf8mb4` character set and `utf8mb4_unicode_ci` collation consistently across MySQL config, migrations, and uniqueness comparison semantics. |
| **P-03** | Invalid explicit `?project=` response | **Approved** | Return `HTTP 404 Not Found` for invalid explicitly requested project IDs; do not silently select another project. |

## 3. Proposed Directory Structure

```text
app/
  Http/
    Controllers/
      ProjectController.php
      TaskController.php
    Requests/
      StoreProjectRequest.php
      UpdateProjectRequest.php
      StoreTaskRequest.php
      UpdateTaskRequest.php
      ReorderTasksRequest.php
  Models/
    Project.php
    Task.php
  Services/
    TaskPriorityService.php

database/
  migrations/
    xxxx_xx_xx_xxxxxx_create_projects_table.php
    xxxx_xx_xx_xxxxxx_create_tasks_table.php
  factories/
    ProjectFactory.php
    TaskFactory.php
  seeders/
    DatabaseSeeder.php

resources/
  views/
    layouts/
      app.blade.php
    components/
      alert.blade.php
      confirm-dialog.blade.php
      empty-state.blade.php
      form-error.blade.php
    projects/
      index.blade.php
      create.blade.php
      edit.blade.php
    tasks/
      index.blade.php
      edit.blade.php
  css/
    app.css
  js/
    app.js
    task-reorder.js

routes/
  web.php

tests/
  Feature/
    ProjectManagementTest.php
    TaskManagementTest.php
    TaskReorderingTest.php
    MySqlConcurrencyAndConstraintsTest.php
  Unit/
    TaskPriorityServiceTest.php
```

## 4. Proposed Route Structure

All routes live in `routes/web.php` and inherit Laravel's `web` middleware group (session, CSRF protection, encrypted cookies).

| Method | URI | Route Name | Controller Action | Purpose |
|---|---|---|---|---|
| `GET` | `/` | `workspace` | `ProjectController@workspace` | Main workspace; selects the first project by `id ASC`, displays its tasks in ascending priority order, shows the no-project/no-task states, and returns `HTTP 404` for invalid explicit `?project=` — P-03. |
| `GET` | `/projects` | `projects.index` | `ProjectController@index` | List projects with task counts and edit/delete actions |
| `GET` | `/projects/create` | `projects.create` | `ProjectController@create` | Render create project form |
| `POST` | `/projects` | `projects.store` | `ProjectController@store` | Validate and create a project |
| `GET` | `/projects/{project}/edit` | `projects.edit` | `ProjectController@edit` | Render edit project form |
| `PUT/PATCH` | `/projects/{project}` | `projects.update` | `ProjectController@update` | Validate and update project name |
| `DELETE` | `/projects/{project}` | `projects.destroy` | `ProjectController@destroy` | Delete empty project; reject safely if tasks exist |
| `GET` | `/tasks` | `tasks.index` | `TaskController@index` | All Tasks workspace with validated project/status filters and bounded pagination |
| `GET` | `/tasks/search` | `tasks.search` | `TaskController@search` | Read-only global task search, capped and deterministically ordered |
| `POST` | `/tasks` | `tasks.store` | `TaskController@store` | Create task under selected project at priority `N + 1` |
| `GET` | `/projects/{project}/tasks` | `projects.tasks.workspace` | `ProjectController@workspace` | Route-bound project workspace with Board/List views and status filtering |
| `POST` | `/projects/{project}/tasks` | `projects.tasks.store` | `TaskController@storeForProject` | Create a task in the route-bound project |
| `GET` | `/tasks/{task}/edit` | `tasks.edit` | `TaskController@edit` | Render task edit view |
| `PUT/PATCH` | `/tasks/{task}` | `tasks.update` | `TaskController@update` | Update task name (priority unchanged) |
| `DELETE` | `/tasks/{task}` | `tasks.destroy` | `TaskController@destroy` | Delete task and normalize remaining project priorities |
| `PATCH` | `/projects/{project}/tasks/reorder` | `projects.tasks.reorder` | `TaskController@reorder` | Persist exact permutation of task IDs for `{project}`; returns JSON |

### Routing Rationale

- Scoping the reorder route under `/projects/{project}/tasks/reorder` makes the project boundary explicit via route model binding and keeps cross-project tampering simple to reject.
- Standard `Task` edit/update/delete routes use implicit route model binding; `404` is returned automatically for unknown IDs.
- No `routes/api.php` is needed; browser `fetch()` sends the CSRF token header (`X-CSRF-TOKEN`) and receives structured JSON from `PATCH /projects/{project}/tasks/reorder`.

### Phase 5 Implementation Record

- `ProjectController` currently owns the workspace shell and the complete project CRUD route set. It uses deterministic `id ASC` ordering, implicit `Project` binding, and safe redirects with flash feedback.
- `StoreProjectRequest` and `UpdateProjectRequest` trim names before validation, enforce non-empty strings and the 255-character limit, apply MySQL-collation-aware uniqueness rules, and allow an update to retain its current name.
- Project creation and updates catch the expected MySQL duplicate-key race on `projects_name_unique` and return field-level validation feedback instead of exposing a database exception.
- Project deletion runs inside a retried transaction, locks the project row with `SELECT ... FOR UPDATE`, checks for existing tasks, and relies on the `ON DELETE RESTRICT` foreign key as defense in depth. Tasks are never cascade-deleted.
- The Phase 5 Blade views implement the approved responsive shell, escaped user data, CSRF tokens, field errors, empty states, native delete confirmation, and project-selector navigation. Task ordering remains deferred to Phase 7.

### Phase 6 Implementation Record

- `TaskController` owns `POST /tasks`, `GET /tasks/{task}/edit`, `PUT/PATCH /tasks/{task}`, and `DELETE /tasks/{task}`. Task editing receives only the validated `name`, so project ownership and priority cannot be reassigned through the form.
- `StoreTaskRequest` trims task names and validates a required existing `project_id` plus a required string name up to 255 characters. Duplicate task names remain allowed by D-02. `UpdateTaskRequest` validates only the trimmed task name.
- `TaskPriorityService::createTask()` locks the parent project row with `FOR UPDATE`, computes `MAX(priority) + 1`, inserts the task, and increments `projects.order_version` exactly once inside a retried transaction.
- `TaskPriorityService::deleteTask()` locks the parent project and target task, deletes the task, shifts remaining rows into a disjoint temporary priority band, assigns final `1..N` priorities, updates `updated_at` only for changed final positions, and increments `order_version` once. Any exception rolls back the deletion, normalization, and version update.
- The workspace now renders the selected project's ordered tasks with priority badges, timestamps, create/edit/delete actions, CSRF-protected forms, accessible errors, and a distinct no-task empty state. Drag-and-drop, keyboard reordering, and the reorder endpoint remain Phase 7 work.

### Phase 7 Implementation Record

- `ReorderTasksRequest` validates the reorder payload shape before the service runs: a non-empty array of distinct positive integer task IDs and a non-negative `order_version`.
- `TaskController@reorder` is a thin JSON endpoint at `PATCH /projects/{project}/tasks/reorder`. It maps stale versions to `409 Conflict`, set mismatches to safe `422` responses, and never exposes database details.
- `TaskPriorityService::reorderTasks()` locks the project row first and then all project tasks. It verifies exact task-set equality, returns a no-op response without writes, and uses a disjoint temporary priority band before assigning the final `1..N` sequence.
- Effective reorders update `updated_at` only for tasks whose final priority changes, increment `projects.order_version` once, and return the authoritative ordered task payload. Any exception rolls back the temporary shift and version update.
- `task-reorder.js` wires the approved SortableJS handle and keyboard controls to the same endpoint, carries the CSRF token and cached version, preserves logical focus, announces results, and restores/reloads authoritative state after failures or stale conflicts.

### Phase 8 Audit Record

- The Phase 8 audit found no architectural defect requiring schema, account, authentication, authorization, repository, DTO, API, or frontend-framework changes.
- Representative workspace and priority queries use the existing `projects` primary key and `tasks_project_id_priority_unique` composite index. Query-count regression coverage confirms the workspace loads project counts and the selected task list with two SELECTs rather than an N+1 pattern.
- The existing parent-project lock order, retried transactions, exact task-set validation, collision-free temporary priority band, timestamp rules, `ON DELETE RESTRICT`, and `order_version` lifecycle remain approved and intact.
- Authentication and authorization remain explicitly outside this assessment's scope; project selection is navigation, not user authorization.

### Phase 03 Implementation Record

- Dedicated `GET/POST /projects/{project}/tasks` routes use implicit `Project` binding, reuse the existing workspace and creation service, reject conflicting submitted project IDs, and preserve the legacy `POST /tasks` contract.
- The sidebar receives the already-loaded project collection and renders escaped project links without per-project queries. `GET /tasks` renders the All Tasks workspace with validated project/status filters, deterministic ordering, and bounded pagination; global reordering is intentionally disabled there.
- Task details and mutation redirects preserve the validated workspace/view context, while project-scoped task operations continue to derive membership from the route or locked task project.

### Phase 04 Final Audit Record

- The final audit found no confirmed SQL injection, XSS, CSRF, mass-assignment, unsafe redirect, cross-project mutation, sensitive-error, or dependency-advisory defect. Live tokenless mutation probes returned `419` for representative POST, PUT, DELETE, and PATCH requests.
- Independent MySQL workers verified stale-version serialization for reorder/reorder, create/reorder, delete/reorder, and status/reorder. A fresh 1,000-task fixture remained unique and contiguous after an effective Kanban move.
- Fresh local measurements were: Board `682.87 ms`/3 queries, List `234.25 ms`/3, All Tasks `16.13 ms`/4, Search `13.90 ms`/2, Details `5.94 ms`/2, and Kanban movement `777.52 ms`/1,006. The intentional linear Kanban write pattern was documented rather than hidden with an unapproved schema change.
- `EXPLAIN` selected `tasks_project_id_priority_unique` for the project-scoped priority query, and `SHOW INDEX` confirmed no redundant project-only index. Browser geometry checks passed at 375/768/1024/1280/1440px with no page-level overflow.
- Authentication and authorization remain outside scope; project selection is not an authorization boundary. The available runtime was PHP 8.5.4, so execution on PHP 8.3 remains unverified despite Composer's PHP 8.3 platform configuration.

## 5. Component Responsibilities

### `Project` & `Task` Models

- `Project`: `hasMany(Task::class)->orderBy('priority')`, `$fillable = ['name']`, casts `order_version` to `integer` (excluded from `$fillable`, managed strictly server-side inside transactions — P-01).
- `Task`: `belongsTo(Project::class)`, `$fillable = ['name']`; `project_id` and `priority` are assigned explicitly by trusted application code and remain protected from mass assignment, with integer casts.

### `Form Requests`

- `StoreProjectRequest`: trim `name`; require non-empty string, `max:255`, `Rule::unique('projects', 'name')`.
- `UpdateProjectRequest`: trim `name`; require non-empty string, `max:255`, `Rule::unique('projects', 'name')->ignore($this->route('project'))`.
- `StoreTaskRequest`: trim `name`; require `project_id` (`integer`, `exists:projects,id`) and `name` (`string`, `max:255`). Duplicate names allowed.
- `UpdateTaskRequest`: trim `name`; validate `name` only (prevent silent mass-reassignment of `project_id` or `priority` through edit form). Duplicate names allowed.
- `ReorderTasksRequest`: require `task_ids` (`required`, `array`, `min:1`); each entry `required`, `integer`, `min:1`, `distinct`; require `order_version` (`required`, `integer`, `min:0` — P-01). Authoritative set-equality and version checks run inside the locked DB transaction.

### `TaskPriorityService`

Single owner of all priority invariants:

1. `createTask(Project $project, string $name): Task`
   - Transaction + `FOR UPDATE` lock on the parent `projects` row.
   - Computes `MAX(priority) + 1` (default `1` if empty).
   - Inserts task, increments `projects.order_version` by `1` (P-01), and returns the task.
2. `deleteTask(Task $task): void`
   - Transaction + `FOR UPDATE` lock on the parent `projects` row (`$task->project_id`).
   - Re-fetches `$task` under lock (handles concurrent double-delete gracefully).
   - Deletes the task.
   - Shifts remaining tasks with `priority > $deletedPriority` down by `1` in ascending order, updating `updated_at` **only for shifted rows**, and increments `projects.order_version` by `1` (P-01).
3. `reorderTasks(Project $project, array $orderedTaskIds, int $expectedOrderVersion): array`
   - Transaction + `FOR UPDATE` lock on the parent `projects` row.
   - Checks `$lockedProject->order_version === $expectedOrderVersion`; throws conflict exception mapped to `HTTP 409 Conflict` on mismatch (D-07, P-01).
   - Locks and loads all tasks belonging to `$project` (`id`, `priority`) ordered by `priority`.
   - Validates exact set equality between `$orderedTaskIds` and the locked project's task IDs (throws validation exception mapped to `422` if mismatched, duplicate, missing, or cross-project).
   - Short-circuits when order is already identical (no writes, no `updated_at` changes, no `order_version` increment).
   - Executes collision-free two-phase priority reassignment while preserving `updated_at` for temporary shifts and unchanged final positions, updating `updated_at` only where final priority changed (see `03-database-design.md`).
   - Increments `projects.order_version` by `1` (P-01).
   - Returns freshly ordered task collection and updated `order_version`.
4. `deleteProject(Project $project): bool` (or handled cleanly in `ProjectController` inside a transaction)
   - Acquires `FOR UPDATE` lock on the `projects` row inside a transaction so a concurrent task creation cannot sneak in between the emptiness check and `DELETE`.
   - Checks `tasks()->exists()`; if true, rejects deletion with a clear user-facing message.
   - Relies on MySQL `ON DELETE RESTRICT` as defense-in-depth.

## 6. Error Handling & Rollback Strategy

- **Validation / Set-Mismatch Errors**: Return `422 Unprocessable Entity` with descriptive, safe messages (JSON for reorder requests; session errors + old input for form submissions).
- **Concurrent Duplicate Project Name**: Catch `QueryException` (`SQLSTATE 23000` / MySQL `1062` on `projects_name_unique`) and return a clean validation error on `name` instead of a `500` error.
- **Stale Reorder Conflict (D-07)**: Return `HTTP 409 Conflict` JSON response with safe message (plus authoritative tasks & version so the browser can immediately refresh/reload cleanly).
- **Invalid Explicit `?project=` Query Parameter (D-04 / P-03)**: Do not silently fall back to another project; return `HTTP 404 Not Found`.
- **Project Delete With Tasks**: Redirect back with error flash message explaining the project still contains tasks.
- **Database Exceptions / Deadlocks**: Laravel `DB::transaction(..., $attempts = 3)` retries transient InnoDB serialization/deadlock errors safely. Unrecoverable failures roll back completely, log server-side via Laravel's logger, and return a generic safe error message without exposing SQL, credentials, or stack traces.
- **Frontend Reorder Recovery**: On any non-2xx or network error (including `409 Conflict`), `task-reorder.js` displays an error banner and restores/reloads the authoritative server order so the DOM never diverges from MySQL.

## 7. Evaluation of Proposed `order_version` Mechanism (P-01 for D-07)

To reject stale reorder requests safely while preserving project-level pessimistic locking (`FOR UPDATE`), four options were evaluated:

| Approach | Assessment |
|---|---|
| **`projects.updated_at` timestamp** | **Rejected.** MySQL `TIMESTAMP` defaults to 1-second resolution (two fast reorders within the same second collide), and project renames also update `updated_at`, causing false conflicts. |
| **Hash of task ID set** | **Rejected.** Detects create/delete only; fails when another user reorders the exact same set of task IDs (`[A,B,C]` vs `[C,B,A]`). |
| **Per-task version column** | **Rejected.** Unnecessarily increases payload and locking complexity because reordering is an atomic project-list operation. |
| **Project-level `order_version` integer column (`P-01`)** | **Recommended (simplest & reliable).** One monotonic integer starting at `0`, already read under the existing `projects` `FOR UPDATE` lock, immune to timestamp precision issues, and decoupled from project/task name edits. |

### Approved `order_version` Rules (P-01 — Locked in Phase 2)

- Column starts at `0` on project creation (`INT UNSIGNED NOT NULL DEFAULT 0`).
- Sent with initial task list page (`data-order-version`) and echoed in every reorder request.
- Checked under `SELECT id, order_version FROM projects WHERE id = ? FOR UPDATE`; mismatch → `HTTP 409 Conflict`.
- Incremented by `1` on successful task create, task delete, or effective reorder.
- **Not** incremented on task name edit, project name edit, unchanged/no-op reorder, or failed/rolled-back transaction.

## 8. Request Flow (Reorder)

```mermaid
sequenceDiagram
    participant U as User / Browser
    participant JS as task-reorder.js
    participant C as TaskController
    participant R as ReorderTasksRequest
    participant S as TaskPriorityService
    participant DB as MySQL 8 (InnoDB)

    U->>JS: Drag task or press Move Up/Down
    JS->>JS: Disable controls & show saving state
    JS->>C: PATCH /projects/{project}/tasks/reorder (CSRF + task_ids + order_version)
    C->>R: Validate payload shape & distinct integers
    R-->>C: Validated payload
    C->>S: reorderTasks(project, task_ids, expectedVersion)
    S->>DB: BEGIN TRANSACTION
    S->>DB: SELECT id, order_version FROM projects WHERE id = ? FOR UPDATE
    alt Stale version (D-07, P-01)
        S-->>DB: ROLLBACK
        C-->>JS: 409 Conflict JSON
        JS-->>U: Show conflict alert & reload authoritative order
    else Current version
        S->>DB: SELECT id, priority FROM tasks WHERE project_id = ? ORDER BY priority FOR UPDATE
        S->>S: Assert exact ID set equality
        alt Mismatch / cross-project / missing ID
            S-->>DB: ROLLBACK
            C-->>JS: 422 JSON error
            JS-->>U: Show error & restore server order
        else No-op (identical order)
            S-->>DB: COMMIT (no writes, timestamps & version unchanged)
            C-->>JS: 200 JSON (unchanged)
        else Effective reorder
            S->>DB: Step 1: Shift priorities by +offset (preserve updated_at)
            S->>DB: Step 2: CASE UPDATE priorities to 1..N (updated_at only if changed)
            S->>DB: Increment order_version by 1
            S->>DB: COMMIT
            C-->>JS: 200 JSON (ordered tasks + new order_version)
            JS-->>U: Update badges, cached version, live region, enable controls
        end
    end
```

## 9. PHP 8.3 Compatibility Strategy

The local environment runs **PHP 8.5.4**, while the assessment requires **PHP 8.3+**.

- Phase 2 will configure `composer.json` (preserving Laravel 12's full structure) with:
  ```json
  {
    "require": {
      "php": "^8.3"
    },
    "config": {
      "platform": {
        "php": "8.3.0"
      }
    }
  }
  ```
- Never run Composer with `--ignore-platform-reqs`.
- Run `composer check-platform-reqs` after install to inspect actual runtime platform requirements.
- Avoid PHP 8.4-only and PHP 8.5-only syntax (e.g., property hooks, asymmetric visibility, unparenthesized `new Foo()->bar()`, pipe operator `|>`).
- **Important distinction**: Resolving dependencies with `config.platform.php = "8.3.0"` verifies **dependency-resolution compatibility only**—it does **not** prove runtime compatibility. An actual PHP 8.3 runtime test remains recommended before final submission if available.
