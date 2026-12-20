import Sortable from 'sortablejs';

const STATUS_ORDER = ['incomplete', 'assigned', 'paused', 'completed'];

const sameOrder = (first, second) => (
    first.length === second.length && first.every((id, index) => id === second[index])
);

const getColumnElements = (board) => (
    STATUS_ORDER
        .map((status) => board.querySelector('[data-kanban-column="' + status + '"]'))
        .filter((column) => column instanceof HTMLElement)
);

const getTaskCards = (column) => (
    Array.from(column.querySelectorAll('[data-kanban-task-card]'))
);

const getBoardState = (board) => Object.fromEntries(
    getColumnElements(board).map((column) => [
        column.dataset.kanbanColumn,
        getTaskCards(column).map((card) => Number(card.dataset.taskId)),
    ]),
);

const sameBoardState = (first, second) => STATUS_ORDER.every((status) => (
    sameOrder(first[status] || [], second[status] || [])
));

const getFocusState = (fallbackTaskId = null) => {
    const activeElement = document.activeElement;
    const card = activeElement?.closest?.('[data-kanban-task-card]');
    const taskId = card?.dataset.taskId || fallbackTaskId;

    if (!taskId) {
        return null;
    }

    return {
        taskId: String(taskId),
        control: activeElement?.matches?.('[data-kanban-key-move]')
            ? 'move-' + activeElement.dataset.kanbanKeyMove
            : activeElement?.matches?.('[data-kanban-status-select]')
                ? 'status'
                : 'drag',
    };
};

const restoreFocus = (board, focusState) => {
    if (!focusState) {
        return;
    }

    const card = board.querySelector('[data-kanban-task-card][data-task-id="' + focusState.taskId + '"]');

    if (!card) {
        return;
    }

    const selector = focusState.control === 'status'
        ? '[data-kanban-status-select]'
        : focusState.control === 'move-up' || focusState.control === 'move-down'
            ? '[data-kanban-key-move="' + focusState.control.replace('move-', '') + '"]'
            : '[data-kanban-task-card]';

    (card.matches(selector) ? card : card.querySelector(selector))?.focus();
};

const updateColumnMetadata = (board) => {
    getColumnElements(board).forEach((column) => {
        const cards = getTaskCards(column);
        const count = column.querySelector('[data-kanban-column-count]');
        const emptyState = column.querySelector('[data-kanban-empty]');

        if (count) {
            count.textContent = String(cards.length);
            count.setAttribute('aria-label', cards.length + ' tasks');
        }

        if (emptyState) {
            emptyState.classList.toggle('hidden', cards.length > 0);
            emptyState.setAttribute('aria-hidden', String(cards.length > 0));
        }

        const controls = cards.flatMap((card) => [
            card.querySelector('[data-kanban-key-move="up"]'),
            card.querySelector('[data-kanban-key-move="down"]'),
        ]);
        const pending = board.dataset.kanbanPending === 'true';

        cards.forEach((card, index) => {
            card.querySelector('[data-kanban-key-move="up"]')?.toggleAttribute(
                'disabled',
                pending || index === 0,
            );
            card.querySelector('[data-kanban-key-move="down"]')?.toggleAttribute(
                'disabled',
                pending || index === cards.length - 1,
            );
            card.querySelector('[data-kanban-status-select]')?.toggleAttribute('disabled', pending);
        });

        controls.forEach((control) => {
            if (control instanceof HTMLButtonElement) {
                control.disabled = pending || control.disabled;
            }
        });
    });
};

const setFeedback = (board, message, tone = 'success') => {
    const feedback = board.closest('section[aria-labelledby]')?.querySelector('[data-kanban-feedback]');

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

const announce = (board, message) => {
    const announcement = board.closest('section[aria-labelledby]')?.querySelector('[data-kanban-announcement]');

    if (announcement) {
        announcement.textContent = message;
    }
};

const restoreBoard = (board, previousState) => {
    const cards = new Map(
        Array.from(board.querySelectorAll('[data-kanban-task-card]'))
            .map((card) => [String(card.dataset.taskId), card]),
    );

    STATUS_ORDER.forEach((status) => {
        const column = board.querySelector('[data-kanban-column="' + status + '"]');
        const container = column?.querySelector('[data-kanban-column-tasks]');

        if (!container) {
            return;
        }

        (previousState[status] || []).forEach((taskId) => {
            const card = cards.get(String(taskId));

            if (card) {
                container.appendChild(card);
                card.querySelector('[data-kanban-status-select]')?.setAttribute('value', status);
                const select = card.querySelector('[data-kanban-status-select]');

                if (select instanceof HTMLSelectElement) {
                    select.value = status;
                }
            }
        });
    });

    updateColumnMetadata(board);
};

const applyAuthoritativeState = (board, payload, focusState) => {
    const cards = new Map(
        Array.from(board.querySelectorAll('[data-kanban-task-card]'))
            .map((card) => [String(card.dataset.taskId), card]),
    );

    payload.tasks.forEach((task) => {
        const card = cards.get(String(task.id));
        const column = board.querySelector('[data-kanban-column="' + task.status + '"]');
        const container = column?.querySelector('[data-kanban-column-tasks]');

        if (!card || !container) {
            return;
        }

        const badge = card.querySelector('[data-kanban-priority]');
        const select = card.querySelector('[data-kanban-status-select]');

        if (badge) {
            badge.textContent = 'Priority ' + task.priority;
            badge.setAttribute('aria-label', 'Priority ' + task.priority);
        }

        if (select instanceof HTMLSelectElement) {
            select.value = task.status;
        }

        container.appendChild(card);
    });

    board.dataset.orderVersion = String(payload.order_version);
    updateColumnMetadata(board);
    restoreFocus(board, focusState);
};

const setPending = (board, sortables, pending) => {
    board.dataset.kanbanPending = String(pending);
    board.setAttribute('aria-busy', String(pending));
    sortables.forEach((sortable) => sortable.option('disabled', pending));
    updateColumnMetadata(board);
};

const submitBoard = async (board, previousState, focusState, sortables) => {
    const nextState = getBoardState(board);

    if (sameBoardState(nextState, previousState) || board.dataset.kanbanPending === 'true') {
        updateColumnMetadata(board);

        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const orderVersion = Number(board.dataset.orderVersion);
    setPending(board, sortables, true);

    try {
        const response = await fetch(board.dataset.kanbanMoveUrl, {
            method: 'PATCH',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken || '',
            },
            body: JSON.stringify({
                columns: nextState,
                order_version: orderVersion,
            }),
        });
        const payload = await response.json().catch(() => ({}));

        if (response.status === 409) {
            setFeedback(board, payload.message || 'This board is stale. The latest board will be loaded.', 'error');
            announce(board, 'The board was stale. Loading the latest board.');
            window.location.reload();

            return;
        }

        if (response.status === 422) {
            restoreBoard(board, previousState);
            setFeedback(board, payload.message || 'The board move was rejected. The previous board was restored.', 'error');
            announce(board, 'The board move was rejected. The previous board was restored.');

            return;
        }

        if (!response.ok || !Array.isArray(payload.tasks) || payload.order_version === undefined) {
            throw new Error('kanban-move-failed');
        }

        applyAuthoritativeState(board, payload, focusState);
        setFeedback(board, 'Board order saved.');
        announce(board, 'Board order saved.');
    } catch {
        restoreBoard(board, previousState);
        setFeedback(board, 'The board move could not be saved. The previous board was restored.', 'error');
        announce(board, 'The board move could not be saved. The previous board was restored.');
    } finally {
        setPending(board, sortables, false);
        restoreFocus(board, focusState);
    }
};

const moveWithinColumn = (card, direction) => {
    const container = card.closest('[data-kanban-column-tasks]');
    const cards = container ? getTaskCards(container.closest('[data-kanban-column]')) : [];
    const index = cards.indexOf(card);

    if (!container || index === -1) {
        return false;
    }

    if (direction === 'up' && index > 0) {
        cards[index - 1].before(card);

        return true;
    }

    if (direction === 'down' && index < cards.length - 1) {
        cards[index + 1].after(card);

        return true;
    }

    return false;
};

const initializeKanbanBoard = (board) => {
    const columns = getColumnElements(board);

    if (
        columns.length !== STATUS_ORDER.length
        || columns.some((column, index) => column.dataset.kanbanColumn !== STATUS_ORDER[index])
        || !board.dataset.kanbanMoveUrl
    ) {
        return;
    }

    const sortables = columns.map((column) => Sortable.create(
        column.querySelector('[data-kanban-column-tasks]'),
        {
            animation: 150,
            chosenClass: 'task-reorder-chosen',
            ghostClass: 'task-reorder-ghost',
            draggable: '[data-kanban-task-card]',
            filter: 'button, a, input, select, textarea, option, summary, [contenteditable="true"], [data-kanban-action-menu]',
            preventOnFilter: true,
            group: {
                name: 'kanban-board',
                pull: true,
                put: true,
            },
            onStart: (event) => {
                if (board.dataset.kanbanPending === 'true') {
                    return;
                }

                event.item.classList.add('is-kanban-dragging');
                board.dataset.kanbanDragging = 'true';
                board.__kanbanDragSnapshot = getBoardState(board);
                board.__kanbanDragFocus = getFocusState(event.item.dataset.taskId);
            },
            onEnd: (event) => {
                event.item.classList.remove('is-kanban-dragging');
                board.dataset.kanbanDragging = 'false';
                board.dataset.kanbanLastDragAt = String(Date.now());

                if (!board.__kanbanDragSnapshot) {
                    return;
                }

                const previousState = board.__kanbanDragSnapshot;
                const focusState = board.__kanbanDragFocus;
                board.__kanbanDragSnapshot = null;
                board.__kanbanDragFocus = null;
                submitBoard(board, previousState, focusState, sortables);
            },
        },
    ));

    board.addEventListener('change', (event) => {
        const select = event.target.closest('[data-kanban-status-select]');

        if (
            !(select instanceof HTMLSelectElement)
            || board.dataset.kanbanPending === 'true'
            || !STATUS_ORDER.includes(select.value)
        ) {
            return;
        }

        const card = select.closest('[data-kanban-task-card]');
        const targetColumn = board.querySelector('[data-kanban-column="' + select.value + '"]');
        const targetContainer = targetColumn?.querySelector('[data-kanban-column-tasks]');

        if (!card || !targetContainer) {
            return;
        }

        const previousState = getBoardState(board);
        const currentColumn = card.closest('[data-kanban-column]');

        if (currentColumn?.dataset.kanbanColumn === select.value) {
            return;
        }

        targetContainer.appendChild(card);
        submitBoard(board, previousState, {
            taskId: card.dataset.taskId,
            control: 'status',
        }, sortables);
    });

    board.addEventListener('click', (event) => {
        const button = event.target.closest('[data-kanban-key-move]');

        if (
            !(button instanceof HTMLButtonElement)
            || board.dataset.kanbanPending === 'true'
        ) {
            return;
        }

        const card = button.closest('[data-kanban-task-card]');

        if (!card) {
            return;
        }

        const previousState = getBoardState(board);

        if (!moveWithinColumn(card, button.dataset.kanbanKeyMove)) {
            return;
        }

        submitBoard(board, previousState, {
            taskId: card.dataset.taskId,
            control: 'move-' + button.dataset.kanbanKeyMove,
        }, sortables);
    });

    updateColumnMetadata(board);
};

export const initializeKanbanBoards = () => {
    document.querySelectorAll('[data-kanban-board]').forEach(initializeKanbanBoard);
};
