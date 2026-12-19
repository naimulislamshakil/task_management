# Database Design

## 1. Database Engine & Normalization

- **Engine**: MySQL 8.x (`InnoDB` storage engine, `utf8mb4` character set, approved collation `utf8mb4_unicode_ci` — P-02).
- **Normalization**: Third Normal Form (3NF). Project names live solely in `projects`; tasks reference `projects.id` via a non-null foreign key. No duplicated project attributes or derived task counts are stored.

### Project Name Collation & Comparison Semantics (D-01 / P-02)

- **Approved collation (P-02)**: `utf8mb4_unicode_ci` (Laravel's standard default for MySQL; widely portable across MySQL 8.x and compatible hosts).
  - **Case-insensitive**: `"Alpha"` and `"alpha"` are treated as duplicates.
  - **Accent-insensitive**: `"Café"` and `"Cafe"` are treated as duplicates.
  - **PAD SPACE**: Trailing spaces compare equal in SQL. Because Form Requests always `trim()` leading and trailing whitespace before validation and persistence, stored names never rely on trailing spaces for distinction.
  - *Alternative considered*: MySQL 8.4's native server default `utf8mb4_0900_ai_ci` (`NO PAD`) was evaluated; `utf8mb4_unicode_ci` was approved in Phase 2 for consistent cross-environment Laravel behavior.
- **Consistency**: Laravel's `Rule::unique('projects', 'name')` executes a SQL lookup directly against `projects.name`, guaranteeing application validation and the database `UNIQUE` constraint share **identical** comparison semantics.

## 2. Entity-Relationship Diagram

```mermaid
erDiagram
    PROJECTS ||--o{ TASKS : "has many (ON DELETE RESTRICT)"
    PROJECTS {
        bigint_unsigned id PK
        varchar_255 name "NOT NULL, duplicates allowed (D-02)"
        timestamp created_at "Laravel managed"
        timestamp updated_at "Laravel managed"
    }
    TASKS {
        bigint_unsigned id PK
        bigint_unsigned project_id FK "NOT NULL"
        varchar_255 name "NOT NULL, duplicates allowed (D-02)"
        int_unsigned priority "NOT NULL"
        timestamp created_at "Laravel managed"
        timestamp updated_at "Laravel managed"
    }
```

## 3. Table Specifications

### `projects`

| Column | Type | Null | Default / Extra | Constraint |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `name` | `VARCHAR(255)` | NO | — | `UNIQUE` (`projects_name_unique`, D-01) |
| `order_version` | `INT UNSIGNED` | NO | `0` | Optimistic concurrency version (D-07, P-01) |
| `created_at` | `TIMESTAMP` | YES | Laravel managed | Creation timestamp |
| `updated_at` | `TIMESTAMP` | YES | Laravel managed | Modification timestamp |

### `tasks`

| Column | Type | Null | Default / Extra | Constraint |
|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `project_id` | `BIGINT UNSIGNED` | NO | — | `FOREIGN KEY` → `projects(id) ON DELETE RESTRICT ON UPDATE CASCADE` |
| `name` | `VARCHAR(255)` | NO | — | Required task name (duplicates allowed — D-02; no unique index) |
| `priority` | `INT UNSIGNED` | NO | — | 1-based position within project |
| `created_at` | `TIMESTAMP` | YES | Laravel managed | Creation timestamp (no auto-update) |
| `updated_at` | `TIMESTAMP` | YES | Laravel managed | Modification timestamp (explicitly managed, no implicit `ON UPDATE CURRENT_TIMESTAMP` — D-03) |

### MySQL 8.4 Compatibility Notes

- Avoids deprecated features removed in MySQL 8.4 (no `AUTO_INCREMENT` on float/double columns, explicit unsigned integer types).
- Uses standard `utf8mb4` and `InnoDB` foreign keys.

## 4. Constraints & Index Strategy

| Table | Index Name | Columns | Type | Rationale |
|---|---|---|---|---|
| `projects` | `PRIMARY` | `(id)` | Primary Key | Row identity and FK target |
| `projects` | `projects_name_unique` | `(name)` | **Unique** | Enforces unique trimmed project names across app & DB (D-01) |
| `tasks` | `PRIMARY` | `(id)` | Primary Key | Row identity |
| `tasks` | `tasks_project_id_priority_unique` | `(project_id, priority)` | **Composite Unique** | Enforces unique priority per project, supports FK lookup on leading column `project_id`, and satisfies `WHERE project_id = ? ORDER BY priority ASC` with no extra index |

### Avoiding Redundant Indexes

- Because `project_id` is the **leftmost prefix** of `UNIQUE (project_id, priority)`, InnoDB uses that index for:
  1. Enforcing the foreign key on `project_id`.
  2. Filtering tasks by `project_id`.
  3. Retrieving tasks already sorted by `priority ASC` without a filesort.
  4. Enforcing uniqueness of `(project_id, priority)`.
- Therefore, **no separate single-column index on `project_id`** is created (note: in Laravel migrations, define the foreign key without letting a redundant index linger, or define `$table->foreignId('project_id')->constrained()->restrictOnDelete();` and confirm with `SHOW INDEX FROM tasks` in Phase 3 that no duplicate index exists).

## 5. Transaction, Locking & Collision-Free Priority Strategy

### Why Locking the Parent `projects` Row Works Best

MySQL InnoDB row locks on `tasks` alone do not prevent race conditions when:
- A project currently has **0 tasks** and two concurrent inserts compute `MAX(priority) + 1 = 1`.
- A project deletion checks `COUNT(*) = 0` while a concurrent task insert runs.

Therefore, **every priority-sensitive or lifecycle mutation acquires a pessimistic lock on the parent `projects` row first**:

```sql
SELECT id FROM projects WHERE id = :project_id FOR UPDATE;
```

Strict lock ordering (`projects` row first, then `tasks` rows scoped to that `project_id`) guarantees:
- Complete serialization of mutations within the same project.
- Full parallelism across *different* projects (project A never blocks project B).
- Zero circular-wait deadlocks.

### Why a Single `CASE` Update Is Insufficient in MySQL

MySQL does **not** support `DEFERRABLE INITIALLY DEFERRED` unique constraints. Unique indexes are checked **row-by-row** during statement execution. A direct `UPDATE tasks SET priority = CASE id ... END` swapping rows `(priority 1 ↔ priority 2)` can fail with MySQL error `1062 Duplicate entry`.

### Guaranteed Collision-Free Two-Phase Reordering

Inside a `DB::transaction(..., 3)` block holding the `projects` row lock:

1. **Lock & Load**:
   ```sql
   SELECT id, priority
   FROM tasks
   WHERE project_id = :project_id
   ORDER BY priority ASC
   FOR UPDATE;
   ```
2. **Validate Exact Permutation**:
   Confirm `submittedIds` has the exact same length and exact same ID set as the loaded rows (no duplicates, missing IDs, nonexistent IDs, or cross-project IDs). If mismatched, roll back and return `422`.
3. **Short-Circuit No-Op**:
   If `submittedIds` already matches the current ID order, commit immediately with zero writes.
4. **Phase 1 — Shift to Disjoint Temporary Band (preserving `updated_at`, D-03)**:
   Compute `$offset = (int) $tasks->max('priority')` (safely `>= 1` and tiny relative to `UINT_MAX = 4,294,967,295` because sequences stay `1..N`).
   ```sql
   UPDATE tasks
   SET priority = priority + :offset,
       updated_at = updated_at
   WHERE project_id = :project_id;
   ```
   Explicitly assigning `updated_at = updated_at` prevents temporary reassignment from modifying business timestamps even if a database host applies `ON UPDATE CURRENT_TIMESTAMP` semantics. Because `priority + offset > max_existing_priority` for every row, no shifted value can ever collide with any unshifted value regardless of row evaluation order.
   *(Defensive guard: if an unexpected externally-corrupted row had `max(priority) > 4294967295 - count`, abort and throw safely rather than risking unsigned overflow.)*
5. **Phase 2 — Assign Final Sequential Priorities (`1..N`) & Selective `updated_at` (D-03)**:
   Determine `$changedIds` in PHP by comparing each task's locked original `priority` against its new 1-based position.
   ```sql
   UPDATE tasks
   SET priority = CASE id
       WHEN :id_1 THEN 1
       WHEN :id_2 THEN 2
       ...
       WHEN :id_n THEN :n
   END,
   updated_at = CASE
       WHEN id IN (:changed_ids) THEN :now
       ELSE updated_at
   END
   WHERE project_id = :project_id
     AND id IN (:id_1, :id_2, ..., :id_n);
   ```
   Every target value lies in `[1, N]` while every existing value lies in `[max+1, 2*max]`. The bands are mathematically disjoint, guaranteeing zero intermediate unique-constraint collisions. Tasks whose final priority did **not** change keep their original `updated_at` timestamp.
6. **Version Increment (P-01)**: Increment `projects.order_version` by `1` inside the same transaction.
7. **Commit**: Atomically exposes the new valid `1..N` sequence. Any exception rolls back Phase 1, Phase 2, and any version increment completely.

### Example Walkthrough (Swapping 3 Tasks)

Initial state: `A=1, B=2, C=3` → Requested order: `[C, A, B]` (`offset = 3`)

- **Phase 1** (`+3`): `A=4, B=5, C=6` (disjoint from `1..3`)
- **Phase 2** (`CASE`): `C=1, A=2, B=3` (disjoint from `4..6`)
- **Result**: Valid contiguous `1..3` with zero intermediate duplicates.

### Task Creation

Under `projects` `FOR UPDATE` lock:
1. `MAX(priority)` for `project_id` → `$next = ($max ?? 0) + 1`.
2. Insert new task with `priority = $next`.
3. Increment `projects.order_version` by `1` (P-01).
4. Commit.

### Task Deletion & Normalization

Under `projects` `FOR UPDATE` lock:
1. Re-fetch target task belonging to `project_id` (`FOR UPDATE`). If already deleted concurrently, abort cleanly (`404` or no-op).
2. Delete task (vacates slot `k`).
3. Normalize remaining tasks sequentially (only rows with `priority > k` change priority and `updated_at` — D-03):
   ```sql
   UPDATE tasks
   SET priority = priority - 1,
       updated_at = :now
   WHERE project_id = :project_id
     AND priority > :deleted_priority
   ORDER BY priority ASC;
   ```
   Tasks with `priority < :deleted_priority` are untouched and keep their original `updated_at`. `ORDER BY priority ASC` guarantees slot `k` is filled by `k+1`, then `k+1` by `k+2`, etc., without unique collisions in MySQL InnoDB. *(Must be verified directly against MySQL 8.4 in integration tests.)*
4. Increment `projects.order_version` by `1` (P-01).
5. Commit.

### Project Deletion

Under `projects` `FOR UPDATE` lock:
1. Check `EXISTS (SELECT 1 FROM tasks WHERE project_id = :project_id)`.
2. If tasks exist, roll back and return a safe validation/flash error explaining that tasks must be deleted first.
3. Otherwise delete the project row. MySQL `ON DELETE RESTRICT` enforces this rule even outside the application layer.

## 6. SQLite vs. MySQL Testing Note

- SQLite does **not** enforce identical locking semantics (`SELECT ... FOR UPDATE`), does **not** support `ORDER BY` in `UPDATE` statements by default, and treats `UNSIGNED INT` and `FOREIGN KEY` pragmas differently.
- Therefore, **MySQL integration tests are mandatory** to validate locking, rollback, foreign-key restriction, composite unique constraint enforcement, and `ORDER BY` normalization.

## 8. Phase 3 Implementation Artifacts

### Migrations (Anonymous Classes)

- `database/migrations/2026_12_19_000001_create_projects_table.php` — `projects` table (`id`, `name` with `projects_name_unique`, `order_version INT UNSIGNED DEFAULT 0`, `timestamps()`, `utf8mb4` / `utf8mb4_unicode_ci`).
- `database/migrations/2026_12_19_000002_create_tasks_table.php` — `tasks` table (`id`, `project_id`, `name`, `priority`, `timestamps()`, `tasks_project_id_priority_unique` declared **before** `tasks_project_id_foreign` with `restrictOnDelete()`).

### Eloquent Models

- `app/Models/Project.php` — `HasFactory`, `$fillable = ['name']`, `order_version` cast to `integer` (excluded from `$fillable`), `tasks(): HasMany`.
- `app/Models/Task.php` — `HasFactory`, `$fillable = ['name']`, `project_id` and `priority` cast to `integer` (excluded from `$fillable`), `project(): BelongsTo`.

### Factory Usage Conventions

- `ProjectFactory`: generates unique realistic project names and initializes `order_version` to `0`.
- `TaskFactory`: defaults `priority` to `1` and supports deterministic sequences (`->for($project)->count(N)->sequence(['priority' => 1], ...)`). Do **not** rely on random priorities or treat factories as production priority logic.

### Development Seeder

- `database/seeders/DemoDataSeeder.php`: restricted strictly to `local` and `testing` environments; runs inside a DB transaction; creates `Website Redesign` (4 tasks) and `Product Launch` (3 tasks) with sequential priorities and matching `order_version`. Skips existing demo projects safely without overwriting data or resetting `order_version`.
- Run explicitly in local development with: `php artisan db:seed --class=DemoDataSeeder`.

### Database Account Isolation & Privilege Notes

- Separate databases and users: `task_manager` (dev) and `task_manager_test` (testing), each scoped strictly to its own schema on `127.0.0.1` (`SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES`).
- **Production note (Phase 10)**: Production runtime accounts should hold narrower DML-only privileges (`SELECT, INSERT, UPDATE, DELETE`), separated from migration credentials.

### Safe Migration Commands

- Development (forward only): `php artisan migrate` and `php artisan migrate:status`.
- Testing lifecycle verification (only against isolated `task_manager_test` after confirming `SELECT DATABASE()` / `CURRENT_USER()`): `php artisan migrate:fresh --env=testing`, `php artisan migrate:rollback --env=testing`, `php artisan migrate --env=testing`.
- **Verification status**:
  - **Testing database (`task_manager_test`, owner-verified on Ubuntu host)**: MySQL `8.4.13`, authenticated as `task_manager_test@127.0.0.1`, Laravel PDO connectivity PASS, `DatabaseSafetyGuard` PASS, fresh migration / rollback / re-migration PASS, `SHOW CREATE TABLE` / `SHOW INDEX` / FK inspection PASS (`InnoDB`, `utf8mb4_unicode_ci`, `projects_name_unique`, `tasks_project_id_priority_unique`, `tasks_project_id_foreign` with `ON DELETE RESTRICT`, no redundant `project_id` index), and `36/36` PHPUnit tests (`130` assertions, `0.96s`) PASS.
- **Development database (`task_manager`)**: owner-verified on the Ubuntu host with MySQL `8.4.13`, account `task_manager@127.0.0.1`, TCP port `3306`, Laravel PDO connectivity, configuration cache clearing, and schema-scoped account privileges all passing. Migration repository creation, `projects` migration, `tasks` migration, and final migration status all passed; both migrations executed successfully in batch `1`. The owner also verified that `task_manager` cannot access `task_manager_test` and `task_manager_test` cannot access `task_manager` (`ERROR 1044 (42000)` in both expected-denial checks).

## 9. Phase 6 Implementation Artifacts

### Task priority service

- `app/Services/TaskPriorityService.php` owns task creation and deletion priority invariants. It uses the approved parent-project lock order, `DB::transaction(..., 3)`, explicit unsigned-range guards, and a collision-free temporary priority band during deletion normalization.
- Task creation appends at `MAX(priority) + 1`, persists `project_id` and `priority` in trusted service code, and increments `projects.order_version` once after the insert succeeds.
- Task deletion re-fetches the target task under the project lock, normalizes all remaining tasks to `1..N`, preserves timestamps for unchanged final priorities, updates changed rows, and increments `order_version` once after successful normalization.

### Phase 6 database behavior

- No migration or table was added. The existing `tasks_project_id_priority_unique` index remains the database enforcement for project-scoped priority uniqueness.
- `TaskController` and its Form Requests never accept client-provided `priority` or `order_version` as writable fields. Only the service can assign priorities or increment the project version.
- MySQL-backed tests cover project-scoped allocation, parent-row locking, deletion normalization, timestamp preservation, rollback, cross-project isolation, and the existing composite unique constraint.

## 10. Phase 7 Implementation Artifacts

### Reorder transaction behavior

- `TaskPriorityService::reorderTasks()` uses the existing `projects.order_version` column; Phase 7 adds no migration, table, index, or relationship.
- The service locks the project row with `FOR UPDATE`, checks the expected version, locks all tasks in that project, and requires the submitted IDs to be an exact permutation of the authoritative task set.
- A no-op order returns the current authoritative payload without changing priorities, timestamps, or `order_version`.
- An effective reorder shifts all rows to a disjoint temporary band with `updated_at = updated_at`, assigns final priorities `1..N`, updates timestamps only for changed final positions, and increments `order_version` once in the same transaction.
- Unsigned priority and version guards reject unsafe overflow before mutation. Exceptions roll back the temporary band, final assignments, and version change together.

### Phase 7 database evidence

The Phase 7 automated suite executed against the isolated MySQL testing database protected by the existing `DatabaseSafetyGuard`. It verified effective and no-op reorder behavior, stale-version rejection, exact-set and cross-project validation, timestamp preservation, project isolation, overflow protection, and rollback. No development database was targeted for destructive testing, and no schema or account was changed.

## 11. Phase 8 Integrity and Performance Review

- `SHOW INDEX FROM projects` showed only `PRIMARY` and `projects_name_unique`; `SHOW INDEX FROM tasks` showed only `PRIMARY` and the approved unique composite `tasks_project_id_priority_unique (project_id, priority)`. No redundant single-column `project_id` index exists.
- Representative `EXPLAIN` plans used the composite task index with `type=ref` and `Using index` for project-scoped task retrieval, project counts, and locked priority reads. The ordered task query did not report a filesort. The project list used the project primary key plus an indexed dependent task-count subquery.
- A measured workspace request with three projects and two tasks per project returned `HTTP 200` after exactly two SELECTs: one project list with `withCount('tasks')` and one selected-project task load. No task N+1 query pattern was observed.
- The Phase 8 regression suite records the bounded query count and verifies that a debug-disabled server error returns `500` without SQLSTATE, stack-trace, or internal exception text.
- No schema, index, foreign key, account, or migration change was necessary or approved during the audit. All database checks used the isolated MySQL testing database; the development database was not mutated.
