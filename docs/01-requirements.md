# Requirements Specification

## 1. Purpose & Assessment Context

This document defines the requirements for the **Task Management** web application built for the **Coalition Technologies PHP/Laravel Developer** technical assessment, including the project-filtering bonus requirement.

Three equally weighted engineering priorities guide all decisions:

1. **Maintainable code**: clean, readable Laravel MVC conventions without unnecessary abstractions.
2. **Professional UI/UX**: responsive, accessible, minimal interface with clear visual hierarchy.
3. **Database integrity**: normalized MySQL 8 schema with strict constraints and concurrency-safe priority ordering.

## 2. Original Assessment Requirements

- Create tasks with a task name, priority, and timestamps.
- Edit tasks.
- Delete tasks.
- Reorder tasks via browser-based drag and drop.
- Automatically update task priorities to match their visual positions (`1` first, then `2`, `3`, ...).
- Persist all data in MySQL.
- Target **PHP 8.3+** and **Laravel 11+** (implemented with **Laravel 12**).
- Provide a custom `README.md` with installation and deployment instructions.
- Prepare the complete application for ZIP submission.

**Bonus requirement (included in scope):**

- Project management functionality.
- Project selection dropdown.
- Display only tasks associated with the selected project.

## 3. Selected Technology Stack

| Layer | Technology | Target Constraint / Notes |
|---|---|---|
| Language | PHP | `^8.3` target (`config.platform.php = "8.3.0"`; local runtime: PHP 8.5.4) |
| Framework | Laravel | `^12.0` |
| Database | MySQL | 8.x (local binaries: MySQL 8.4.13) |
| Templating | Laravel Blade | Native components and layouts |
| Styling | Tailwind CSS | v4 via Vite (`@tailwindcss/vite`) |
| Client Scripting | Vanilla JavaScript | ES modules, no frontend framework |
| Drag and Drop | SortableJS | Latest stable release |
| Asset Bundler | Vite | Laravel Vite plugin |
| ORM | Eloquent ORM | Parameterized queries, relationships |
| Testing | PHPUnit | Unit, Feature, and MySQL integration tests |
| Code Style | Laravel Pint | Standard Laravel preset |
| Version Control | Git | Standard commit workflow (starts Phase 2+) |

No additional frameworks or dependencies may be introduced without explicit approval.

## 4. Functional Requirements

### 4.1 Project Management

Project management must be implemented before task management.

- **FR-P1**: Create a new project with a validated, trimmed, **unique** name.
- **FR-P2**: Edit an existing project's name while allowing the project to retain its own current name.
- **FR-P3**: Delete an existing project **only if it contains no tasks**.
- **FR-P4**: Display the list of available projects for management.
- **FR-P5**: Allow selecting an active project from a dropdown on the main workspace view. When no project is explicitly selected, default to the first created project (`id ASC`).
- **FR-P6**: Display only tasks belonging to the selected project. Return `HTTP 404 Not Found` when an explicitly requested project ID is invalid (P-03); do **not** silently fall back to another project.
- **FR-P7**: Display a clear empty state with a call to action when no projects exist.
- **FR-P8**: Block deletion of any project that has one or more tasks, explaining why deletion was prevented.
- **FR-P9**: Reject duplicate project names with clear validation feedback and handle concurrent duplicate creation gracefully.

### 4.2 Task Management

- **FR-T1**: Create a task under an existing, valid project.
- **FR-T2**: Edit a task's name.
- **FR-T3**: Delete a task after explicit user confirmation.
- **FR-T4**: Display tasks for the selected project ordered by `priority ASC`.
- **FR-T5**: Automatically assign the next sequential priority (`max + 1`, or `1` if the project has no tasks) on creation, appending to the end of the project's list.
- **FR-T6**: Persist `created_at` and `updated_at` timestamps on every task.
- **FR-T7**: Normalize remaining task priorities in that project immediately after task deletion so no gaps remain.
- **FR-T8**: Prevent task creation without a valid, existing project.

### 4.3 Priority Management

- **FR-R1**: Reorder tasks within a project via browser-based drag and drop (SortableJS).
- **FR-R2**: Provide keyboard-accessible priority reordering controls (Move Up / Move Down) using the same server-side logic as drag and drop. No non-JavaScript reordering fallback is required.
- **FR-R3**: Persist updated priorities in MySQL and preserve order after full page refresh.
- **FR-R4**: Maintain an independent priority sequence (`1..N`) per project.
- **FR-R5**: Guarantee priorities start at `1` and stay sequential without duplicates or gaps after every mutation.
- **FR-R6**: Reject cross-project reordering attempts.
- **FR-R7**: Reject reorder payloads containing duplicate, missing, non-numeric, invalid, or unrelated task IDs.
- **FR-R8**: Handle concurrent task creation, deletion, and reordering safely via database transactions and locking.
- **FR-R9**: Reject stale reorder requests (`HTTP 409 Conflict`) so an older browser state cannot overwrite a newer task ordering.
- **FR-R10**: Display clear UI feedback when a reorder request fails or conflicts.
- **FR-R11**: Restore or reload the authoritative server task order and `order_version` (P-01) after a failed or conflicting reorder request.
- **FR-R12**: Update task `updated_at` timestamps only when a task's final persisted priority or another attribute actually changes.

## 5. Business Rules

| ID | Rule |
|---|---|
| BR-01 | Every task must belong to exactly one existing project. |
| BR-02 | A project with at least one task cannot be deleted (enforced by both application logic and MySQL `ON DELETE RESTRICT`). |
| BR-03 | Task priorities are scoped per project and form a contiguous sequence `1, 2, ..., N`. |
| BR-04 | Newly created tasks are always appended at position `N + 1` within their project. |
| BR-05 | Deleting task at priority `k` shifts tasks `k + 1 .. N` down by `1`. |
| BR-06 | Reordering requires an exact permutation of all current task IDs belonging to the target project. |
| BR-07 | Project names and task names are required, trimmed strings with a maximum length of 255 characters. |
| BR-08 | Empty projects are valid and display a helpful empty-tasks state. |
| BR-09 | Duplicate project names are **not allowed** (D-01). Names are trimmed before validation/persistence, enforced by both server-side validation and a DB unique constraint using consistent collation semantics, and self-updates remain permitted. |
| BR-10 | Duplicate task names **are allowed**, including within the same project (D-02). |
| BR-11 | Task `updated_at` updates whenever a task's final persisted priority changes (reorder, keyboard reorder, or delete normalization). Tasks whose final priority stays unchanged preserve `updated_at`. Temporary in-transaction shifts must not independently alter `updated_at` (D-03). |
| BR-12 | Default project selection uses the first created project (`ORDER BY id ASC`). Invalid explicitly requested project IDs return `HTTP 404 Not Found` rather than silently falling back (D-04, P-03). |
| BR-13 | No non-JS reordering fallback is required; both drag-and-drop and keyboard Move Up / Move Down remain mandatory and share one server-side workflow (D-05). |
| BR-14 | Stale reorder requests must be rejected with `HTTP 409 Conflict` using `projects.order_version` optimistic concurrency inside the `FOR UPDATE` lock so older browser state cannot overwrite newer task order (D-07, P-01). |

## 6. Non-Functional Requirements

- **Usability & Responsiveness**: Clean, accessible workflow across desktop, tablet, and mobile viewports with WCAG AA color contrast.
- **Performance**: Efficient single-query retrieval of project tasks using composite indexing; minimal JS bundle size.
- **Reliability & Integrity**: ACID transactions for all priority-sensitive writes; zero partial updates or unique-constraint leaks.
- **Security**: CSRF protection, server-side validation, Blade escaping, parameterized Eloquent queries, mass-assignment protection, and safe error handling.
- **Maintainability**: Thin controllers, Form Requests, centralized `TaskPriorityService`, Laravel Pint formatting, clear return types, and automated PHPUnit tests.
- **Portability**: Target PHP `^8.3` dependency resolution (`config.platform.php = "8.3.0"`) and avoid PHP 8.4/8.5-only syntax. Note: dependency-resolution compatibility is distinct from runtime testing on an actual PHP 8.3 interpreter.

## 7. Explicit Scope Restrictions (Out of Scope)

Do **not** implement any of the following:

- Authentication, login, or user registration.
- Role-based access control (RBAC) or user-level authorization.
- Redis or external caching layers.
- Microservices or containerization (Docker).
- Notifications or email delivery.
- Task deadlines / due dates.
- Task status columns or completion checkboxes.
- Kanban boards.
- File attachments.
- External third-party service integrations.
- Unnecessary REST API layers or SPA frameworks.
- Unapproved extra features or dashboard vanity metrics.

> **Deployment Note**: Because authentication is out of scope, this application operates as a shared task manager and must not be deployed publicly without external access controls.

## 8. Acceptance Criteria Summary

- All Project CRUD operations work with server-side validation, unique trimmed project names (with self-update support and concurrent-duplicate handling), and safe delete restriction.
- Default project selection uses `id ASC`; invalid explicit `?project=` values do not silently fall back; empty states render clearly for zero projects and zero tasks.
- Task CRUD operations allow duplicate task names and maintain sequential `1..N` priorities per project across creates, edits, deletes, and reorders.
- Task `updated_at` changes only when final persisted priority (or another task attribute) changes.
- Invalid, missing, duplicate, or cross-project reorder payloads are rejected cleanly with HTTP `422` and zero DB mutation.
- Stale reorder requests are rejected with HTTP `409 Conflict`, and the browser reloads the authoritative task order.
- Drag-and-drop and keyboard reordering persist in MySQL across page reloads and revert/reload cleanly on failure.
- MySQL integration tests verify transactions, row locking, foreign keys, composite/unique constraints, timestamps, stale conflict handling, and concurrent mutations.
- Code conforms to Laravel Pint rules and passes PHPUnit tests with zero unhandled errors.
