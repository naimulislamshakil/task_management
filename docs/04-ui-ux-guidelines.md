# UI/UX Guidelines

## 1. Design Direction

Minimal, crisp, modern productivity interface inspired by clean SaaS workspace tools. No visual clutter, no vanity KPI widgets, no distracting animations.

## 2. Design System Tokens

| Token | Value | Usage |
|---|---|---|
| Primary | `#4F46E5` (Indigo 600) | Primary buttons, focus rings, active accents |
| Primary Hover | `#4338CA` (Indigo 700) | Hover states |
| Primary Subtle | `#EEF2FF` (Indigo 50) | Priority badge background, selected drag highlight |
| Page Background | `#F8FAFC` (Slate 50) | App canvas |
| Surface | `#FFFFFF` | Cards, panels, modals, dropdowns |
| Border | `#E2E8F0` (Slate 200) | Subtle dividers and card borders |
| Text Primary | `#0F172A` (Slate 900) | Headings, task titles |
| Text Secondary | `#475569` (Slate 600) | Metadata, timestamps, helper text |
| Danger | `#DC2626` (Red 600) | Delete actions, error states |
| Success | `#059669` (Emerald 600) | Save confirmations, flash messages |
| Typography | `Inter`, system sans fallbacks | Loaded cleanly with `font-sans` stack |
| Border Radius | `0.5rem` (inputs/buttons), `0.75rem` (cards/modals) | Consistent rounded corners |
| Elevation | Subtle borders + `shadow-xs` / `shadow-sm` | Clean visual hierarchy |

All interactive text and badge combinations must maintain at least **WCAG AA** contrast (`4.5:1` for normal text, `3:1` for large text and UI components).

## 3. Responsive Layout

| Breakpoint | Layout |
|---|---|
| Desktop (`>= 1024px`) | Centered container (`max-w-4xl` / `max-w-5xl`), single-row workspace toolbar (project dropdown + actions), full task rows with inline edit/delete and reorder controls |
| Tablet (`768px – 1023px`) | Compact padding, wrapped toolbar controls where needed, comfortable touch targets |
| Mobile (`< 768px`) | Stacked header & toolbar, full-width dropdown and buttons, generous `44px` minimum touch targets for drag handles and action buttons |

## 4. Required Interface Elements

- **Application Header**: App title/brand linking to `/`, concise navigation link to **Manage Projects** (`/projects`).
- **Project Controls Bar** (on `/`):
  - Accessible `<label>` + `<select>` project dropdown (`GET /?project={id}`), defaulting to the first created project (`id ASC`) when none is explicitly selected (D-04).
  - Selected project summary (name, task count as plain contextual info—no KPI dashboard cards).
  - Quick actions: **New Project**, **Edit Project**, **Delete Project** (disabled or clearly explained with confirmation if tasks exist).
  - Invalid explicit `?project=` requests return `HTTP 404 Not Found` with a clear not-found page and a link back to `/` rather than silently switching projects (D-04, P-03).
- **Task Creation Form**: Clean inline form at the top of the selected project card (hidden/disabled when no project exists) with task name input, submit button, loading state, and inline validation message.
- **Sortable Task List**:
  - Ordered by ascending priority (`1, 2, 3, ...`).
  - Each row shows: drag handle icon, priority badge (`#1`, `#2`, ...), task name, subtle timestamp (`created`/`updated` tooltip or compact metadata), keyboard-accessible **Move Up / Move Down** buttons (disabled at top/bottom bounds), **Edit** link/action, and **Delete** button.
- **Confirmation Dialogs**: Reusable native `<dialog>`-based confirmation component for deleting tasks and deleting projects.
- **Feedback & States**:
  - Success/error flash banners (`role="status"` / `role="alert"`).
  - Inline field validation messages tied via `aria-describedby`.
  - Saving indicator and temporarily disabled reorder controls during in-flight reorder requests.
  - Distinct **No Projects** empty state (prompts user to create their first project).
  - Distinct **No Tasks in Project** empty state (prompts user to add the first task).

## 5. Drag-and-Drop & Keyboard Accessibility

- **SortableJS Configuration**:
  - Dedicated drag handle (`.js-drag-handle`) so text selection, links, and buttons work normally on desktop and touch devices.
  - Subtle `ghostClass` / `chosenClass` styling and short transition (`animation: 150`).
  - `touch-action: none` on the handle only to prevent accidental page scrolling while dragging on mobile.
- **Keyboard Reordering (D-05)**:
  - Every task row includes clearly labeled **Move up** (`aria-label="Move [Task Name] up"`) and **Move down** buttons.
  - Both drag-and-drop and Move Up / Move Down funnel through the **exact same JS reorder function** and `PATCH /projects/{project}/tasks/reorder` endpoint. A non-JavaScript reordering fallback is not required.
  - After reordering via keyboard, focus stays logically on the moved task's corresponding control and a visually hidden live region (`aria-live="polite"`) announces the new position.
- **Failure & Conflict Recovery (D-07)**:
  - Before submitting a reorder request, snapshot the previous DOM order and send the cached project `order_version` (P-01).
  - On `HTTP 409 Conflict` (stale state from another tab/user), display an accessible conflict alert and **reload the authoritative task list and version** from the server so outdated DOM order cannot overwrite newer state.
  - On any other non-2xx or network error, restore the previous order (or reload if server state is uncertain), update priority badges to match, and display an accessible error alert.

## 6. Blade Component Structure

- `layouts/app.blade.php`: Document shell, Vite assets, header, flash messages, main slot, `<dialog>` confirm mount.
- `components/alert.blade.php`: Dismissible success/error/warning banner.
- `components/confirm-dialog.blade.php`: Accessible confirmation modal wired without inline script bloat.
- `components/empty-state.blade.php`: Reusable empty-state block with icon, title, message, and optional action slot.
- `components/form-error.blade.php`: Consistent inline validation message rendering.

## 7. CSS & JavaScript Organization

- `resources/css/app.css`: `@import "tailwindcss";`, `@theme` tokens (colors, font family), minimal SortableJS ghost/chosen helper classes.
- `resources/js/app.js`: Entry point initializing confirmation dialogs, project selector auto-navigation, and form submit double-click guards. The task reordering module remains a Phase 7 deliverable.
- `resources/js/task-reorder.js`: Isolated module encapsulating SortableJS setup, Move Up / Move Down buttons, snapshot/rollback, `fetch()` with CSRF token, badge syncing, disabled/loading state, and live-region announcements.
- **No large inline `<script>` blocks** or duplicated CSS rules inside Blade templates.

## 8. Phase 4 Implementation Record

- `resources/css/app.css` defines the approved `@theme` color, typography, radius, and elevation tokens. The font stack starts with Inter and falls back to the system sans stack.
- `resources/views/layouts/app.blade.php` provides the HTML document shell, CSRF metadata, conditional Vite asset references, accessible header/navigation, flash region, main landmark, and confirmation dialog mount.
- `resources/views/components/alert.blade.php` supports success, error, and warning semantics with dismissible controls and `role="status"` or `role="alert"`.
- `resources/views/components/confirm-dialog.blade.php` uses the native `<dialog>` element and exposes a confirmed event hook without inline JavaScript.
- `resources/views/components/empty-state.blade.php` supports an icon, title, message, and optional action slot.
- `resources/views/components/form-error.blade.php` renders field-level messages with an addressable error ID and alert semantics.
- At the end of Phase 4, `resources/js/app.js` contained only shell behavior; task reordering remains deferred to Phase 7. Phase 5/6 use the same confirmation, selector, submit-guard, and accessible Blade patterns for project/task CRUD.
- `resources/views/welcome.blade.php` now consumes the shared layout and demonstrates the shell without adding business endpoints or database behavior.

## 9. Phase 6 Implementation Record

- The workspace now renders the selected project's tasks in ascending priority order with a priority badge, task name, created/updated timestamps, edit action, and confirmed delete action.
- Task creation is an inline, CSRF-protected form with a labelled input, maxlength, submit guard, duplicate-name guidance, and field-level validation feedback.
- The workspace distinguishes the no-project state from the no-task state. Task edit uses the existing responsive form pattern and explains that project and priority remain unchanged.
- No drag handle, Move Up/Move Down control, SortableJS activation, reorder endpoint, or fake client-side task state was added; those controls are Phase 7 scope.

## 10. Phase 7 Implementation Record

- Each rendered task row now has a dedicated `.js-drag-handle`, priority badge, and labelled Move Up / Move Down buttons. Boundary buttons are disabled and interactive controls retain the existing visible focus-ring and touch-target patterns.
- `resources/js/task-reorder.js` initializes SortableJS with a short animation and handle-only dragging. Drag and keyboard actions use the same `PATCH` request path, CSRF metadata, cached `order_version`, and authoritative response handling.
- In-flight controls are disabled and the list exposes `aria-busy`. A polite live region announces successful moves, while error/conflict feedback uses an accessible alert and restores or reloads the server order.
- The task list uses an ordered-list semantic, stable task-row identifiers, labelled handles and controls, and escaped task names. No new frontend framework or inline script block was introduced.
