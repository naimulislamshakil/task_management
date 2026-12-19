import Sortable from 'sortablejs';

const sameOrder = (first, second) => (
    first.length === second.length && first.every((id, index) => id === second[index])
);

const getRows = (list) => Array.from(list.querySelectorAll('[data-task-row]'));

const getTaskIds = (list) => getRows(list).map((row) => Number(row.dataset.taskId));

const getFocusState = (list, fallbackTaskId = null) => {
    const activeElement = document.activeElement;
    const row = activeElement?.closest?.('[data-task-row]');
    const taskId = row?.dataset.taskId || fallbackTaskId;

    if (!taskId) {
        return null;
    }

    return {
        taskId: String(taskId),
        control: activeElement?.matches?.('[data-move-task]')
            ? activeElement.dataset.moveTask
            : 'drag',
    };
};

const restoreOrder = (list, order) => {
    const rows = new Map(getRows(list).map((row) => [row.dataset.taskId, row]));

    order.forEach((taskId) => {
        const row = rows.get(String(taskId));

        if (row) {
            list.appendChild(row);
        }
    });
};

const restoreFocus = (list, focusState) => {
    if (!focusState) {
        return;
    }

    const row = getRows(list).find((candidate) => candidate.dataset.taskId === focusState.taskId);

    if (!row) {
        return;
    }

    const preferredControl = focusState.control === 'drag'
        ? row.querySelector('[data-drag-handle]')
        : row.querySelector('[data-move-task="' + focusState.control + '"]');
    const fallbackControl = row.querySelector('[data-drag-handle]');
    const control = preferredControl?.disabled ? fallbackControl : preferredControl;

    control?.focus();
};

const setFeedback = (list, message, tone = 'success') => {
    const feedback = list.closest('section')?.querySelector('[data-reorder-feedback]');

    if (!feedback) {
        return;
    }

    feedback.hidden = false;
    feedback.textContent = message;
    feedback.className = tone === 'error'
        ? 'mt-3 text-sm font-medium text-danger'
        : 'mt-3 text-sm font-medium text-success';
    feedback.setAttribute('role', tone === 'error' ? 'alert' : 'status');
};

const announce = (list, message) => {
    const announcement = list.closest('section')?.querySelector('[data-reorder-announcement]');

    if (announcement) {
        announcement.textContent = message;
    }
};

const updateControls = (list, pending) => {
    const rows = getRows(list);

    rows.forEach((row, index) => {
        const moveUp = row.querySelector('[data-move-task="up"]');
        const moveDown = row.querySelector('[data-move-task="down"]');

        if (moveUp) {
            moveUp.disabled = pending || index === 0;
        }

        if (moveDown) {
            moveDown.disabled = pending || index === rows.length - 1;
        }
    });

    list.setAttribute('aria-busy', pending ? 'true' : 'false');
};

const applyAuthoritativeOrder = (list, payload, focusState = null) => {
    const rows = new Map(getRows(list).map((row) => [row.dataset.taskId, row]));

    payload.tasks.forEach((task) => {
        const row = rows.get(String(task.id));

        if (!row) {
            return;
        }

        const badge = row.querySelector('[data-priority-badge]');

        if (badge) {
            badge.textContent = '#' + task.priority;
            badge.setAttribute('aria-label', 'Priority ' + task.priority);
        }

        list.appendChild(row);
    });

    list.dataset.orderVersion = String(payload.order_version);
    updateControls(list, false);
    restoreFocus(list, focusState);
};

const submitReorder = async (list, nextOrder, previousOrder, focusState, sortable) => {
    if (sameOrder(nextOrder, previousOrder) || list.dataset.reorderPending === 'true') {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const orderVersion = Number(list.dataset.orderVersion);
    list.dataset.reorderPending = 'true';
    sortable.option('disabled', true);
    updateControls(list, true);

    try {
        const response = await fetch(list.dataset.reorderUrl, {
            method: 'PATCH',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify({
                task_ids: nextOrder,
                order_version: orderVersion,
            }),
        });
        const payload = await response.json().catch(() => ({}));

        if (response.status === 409) {
            setFeedback(list, payload.message || 'This task order is stale. The latest order will be loaded.', 'error');
            announce(list, 'The task order was stale. Loading the latest task order.');
            window.location.reload();

            return;
        }

        if (response.status === 422) {
            restoreOrder(list, previousOrder);
            updateControls(list, false);
            setFeedback(list, payload.message || 'The task order was rejected. The previous order was restored.', 'error');
            announce(list, 'The task order was rejected. The previous order was restored.');

            return;
        }

        if (!response.ok || !Array.isArray(payload.tasks) || payload.order_version === undefined) {
            throw new Error('reorder-failed');
        }

        applyAuthoritativeOrder(list, payload, focusState);
        const movedTask = payload.tasks.find((task) => String(task.id) === focusState?.taskId);
        const position = movedTask?.priority || 0;
        setFeedback(list, 'Task order saved.');
        announce(list, position ? 'Task moved to priority ' + position + '.' : 'Task order saved.');
    } catch {
        restoreOrder(list, previousOrder);
        updateControls(list, false);
        setFeedback(list, 'Task order could not be saved. The previous order was restored.', 'error');
        announce(list, 'Task order could not be saved. The previous order was restored.');
    } finally {
        list.dataset.reorderPending = 'false';
        sortable.option('disabled', false);
        updateControls(list, false);
    }
};

const initializeTaskList = (list) => {
    let dragSnapshot = null;
    let dragFocus = null;

    const sortable = Sortable.create(list, {
        animation: 150,
        chosenClass: 'task-reorder-chosen',
        ghostClass: 'task-reorder-ghost',
        handle: '[data-drag-handle]',
        onStart: (event) => {
            dragSnapshot = getTaskIds(list);
            dragFocus = getFocusState(list, event.item.dataset.taskId);
        },
        onEnd: () => {
            if (!dragSnapshot) {
                return;
            }

            const previousOrder = dragSnapshot;
            const nextOrder = getTaskIds(list);
            const focusState = dragFocus;
            dragSnapshot = null;
            dragFocus = null;

            submitReorder(list, nextOrder, previousOrder, focusState, sortable);
        },
    });

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-move-task]');

        if (!button || !list.contains(button) || button.disabled || list.dataset.reorderPending === 'true') {
            return;
        }

        const row = button.closest('[data-task-row]');
        const rows = getRows(list);
        const index = rows.indexOf(row);
        const previousOrder = getTaskIds(list);
        const direction = button.dataset.moveTask;

        if (!row || index === -1) {
            return;
        }

        if (direction === 'up' && index > 0) {
            rows[index - 1].before(row);
        } else if (direction === 'down' && index < rows.length - 1) {
            rows[index + 1].after(row);
        } else {
            return;
        }

        submitReorder(list, getTaskIds(list), previousOrder, {
            taskId: row.dataset.taskId,
            control: direction,
        }, sortable);
    });

    updateControls(list, false);
};

export const initializeTaskReordering = () => {
    document.querySelectorAll('[data-task-list]').forEach((list) => {
        if (list.dataset.reorderEnabled === 'false') {
            return;
        }

        initializeTaskList(list);
    });
};
