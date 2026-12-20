import { initializeTaskReordering } from './task-reorder';
import { initializeKanbanBoards } from './kanban';

const dismissAlerts = () => {
    document.querySelectorAll('[data-dismiss-alert]').forEach((button) => {
        button.addEventListener('click', () => {
            button.closest('[data-alert]')?.remove();
        });
    });
};

const initializeConfirmationDialogs = () => {
    document.querySelectorAll('[data-confirm-dialog]').forEach((dialog) => {
        dialog.addEventListener('close', () => {
            const trigger = dialog.__confirmTrigger;

            if (dialog.returnValue === 'confirm' && trigger) {
                trigger.dispatchEvent(new CustomEvent('confirmed', { bubbles: true }));

                if (trigger.dataset.confirmSubmit === 'true') {
                    trigger.form?.requestSubmit(trigger);
                }
            }

            dialog.__confirmTrigger = null;
        });
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-confirm-target]');

        if (!trigger) {
            return;
        }

        event.preventDefault();

        const dialog = document.querySelector(trigger.dataset.confirmTarget);

        if (!(dialog instanceof HTMLDialogElement)) {
            return;
        }

        const message = trigger.dataset.confirmMessage;
        const confirmLabel = trigger.dataset.confirmLabel;
        const messageElement = dialog.querySelector('[data-confirm-dialog-message]');
        const confirmButton = dialog.querySelector('[data-confirm-dialog-confirm]');

        if (message && messageElement) {
            messageElement.textContent = message;
        }

        if (confirmLabel && confirmButton) {
            confirmButton.textContent = confirmLabel;
        }

        dialog.__confirmTrigger = trigger;
        dialog.showModal();
        confirmButton?.focus();
    });
};

const initializeProjectSelectors = () => {
    document.querySelectorAll('[data-project-selector]').forEach((selector) => {
        selector.addEventListener('change', () => {
            const url = new URL(
                selector.dataset.navigationBase || window.location.pathname,
                window.location.origin,
            );
            const parameter = selector.dataset.projectParameter || 'project';

            if (selector.value) {
                url.searchParams.set(parameter, selector.value);
            } else {
                url.searchParams.delete(parameter);
            }

            window.location.assign(url.toString());
        });
    });
};

const initializeSubmitGuards = () => {
    document.querySelectorAll('form[data-disable-on-submit]').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((control) => {
                control.disabled = true;
            });
        });
    });
};

const initializeTaskCreateModal = () => {
    const modal = document.querySelector('[data-task-create-modal]');
    const nameInput = modal?.querySelector('#task-name');
    const statusSelect = modal?.querySelector('#task-create-status');
    const openButtons = document.querySelectorAll('[data-task-create-open]');
    const closeButtons = modal?.querySelectorAll('[data-task-create-close]') ?? [];

    if (!(modal instanceof HTMLDialogElement) || !(nameInput instanceof HTMLInputElement)) {
        return;
    }

    let lastTrigger = null;

    const close = () => {
        if (modal.open) {
            modal.close();
        }
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', () => {
            lastTrigger = button;

            if (statusSelect instanceof HTMLSelectElement && button.dataset.taskStatus) {
                statusSelect.value = button.dataset.taskStatus;
            }

            if (!modal.open) {
                modal.showModal();
            }

            nameInput.focus();
        });
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', close);
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            close();
        }
    });

    modal.addEventListener('close', () => {
        if (lastTrigger instanceof HTMLElement) {
            lastTrigger.focus();
        }

        lastTrigger = null;
    });

    if (modal.dataset.taskCreateOpen === 'true' && !modal.open) {
        modal.showModal();
        nameInput.focus();
    }
};

const initializeTaskDetailsModal = () => {
    const modal = document.querySelector('[data-task-details-modal]');
    const updateForm = modal?.querySelector('[data-task-details-update-form]');
    const deleteForm = modal?.querySelector('[data-task-details-delete-form]');
    const deleteButton = modal?.querySelector('[data-task-details-delete]');
    const deleteSubmit = deleteForm?.querySelector('[data-task-details-delete-submit]');
    const title = modal?.querySelector('[data-task-details-title]');
    const nameInput = modal?.querySelector('[data-task-details-name]');
    const descriptionInput = modal?.querySelector('[data-task-details-description]');
    const statusSelect = modal?.querySelector('[data-task-details-status]');
    const taskIdInput = modal?.querySelector('[data-task-details-id]');
    const project = modal?.querySelector('[data-task-details-project]');
    const priority = modal?.querySelector('[data-task-details-priority]');
    const created = modal?.querySelector('[data-task-details-created]');
    const updated = modal?.querySelector('[data-task-details-updated]');
    const closeButtons = modal?.querySelectorAll('[data-task-details-close], [data-task-details-cancel]') ?? [];

    if (
        !(modal instanceof HTMLDialogElement)
        || !(updateForm instanceof HTMLFormElement)
        || !(deleteForm instanceof HTMLFormElement)
        || !(deleteButton instanceof HTMLButtonElement)
        || !(deleteSubmit instanceof HTMLButtonElement)
        || !(title instanceof HTMLElement)
        || !(nameInput instanceof HTMLInputElement)
        || !(descriptionInput instanceof HTMLTextAreaElement)
        || !(statusSelect instanceof HTMLSelectElement)
        || !(taskIdInput instanceof HTMLInputElement)
        || !(project instanceof HTMLElement)
        || !(priority instanceof HTMLElement)
        || !(created instanceof HTMLElement)
        || !(updated instanceof HTMLElement)
    ) {
        return;
    }

    const statusValues = ['incomplete', 'assigned', 'paused', 'completed'];
    let lastTrigger = null;

    const taskUrl = (taskId) => {
        const numericId = Number(taskId);

        if (!Number.isSafeInteger(numericId) || numericId < 1) {
            return null;
        }

        const url = new URL(
            modal.dataset.taskDetailsUpdateBase || '/tasks',
            window.location.origin,
        );
        const basePath = url.pathname.replace(/\/$/, '');
        url.pathname = basePath + '/' + numericId;

        return url.toString();
    };

    const focusableElements = () => [...modal.querySelectorAll(
        'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href]',
    )].filter((element) => {
        if (!(element instanceof HTMLElement)) {
            return false;
        }

        return !element.hidden && element.getClientRects().length > 0;
    });

    const close = () => {
        if (modal.open) {
            modal.close();
        }
    };

    const open = (trigger, useOldValues = false) => {
        const source = trigger.matches('[data-kanban-task-card]')
            ? trigger
            : trigger.closest('[data-kanban-task-card]') || trigger;
        const data = source.dataset;
        const action = taskUrl(data.taskId);

        if (!action || typeof data.taskName !== 'string') {
            return;
        }

        lastTrigger = trigger;
        modal.dataset.taskDetailsRestoreId = data.taskId;
        modal.dataset.taskDetailsRestoreKind = trigger.matches('[data-task-details-title]')
            ? 'title'
            : 'trigger';
        title.textContent = data.taskName;
        nameInput.value = data.taskName;
        descriptionInput.value = data.taskDescription || '';
        project.textContent = data.taskProjectName || '';
        priority.textContent = data.taskPriority ? '#' + data.taskPriority : '—';
        created.textContent = data.taskCreated || '—';
        updated.textContent = data.taskUpdated || '—';
        statusSelect.value = statusValues.includes(data.taskStatus)
            ? data.taskStatus
            : 'incomplete';
        taskIdInput.value = data.taskId;
        updateForm.action = action;
        deleteForm.action = action;
        deleteButton.dataset.confirmMessage = 'Delete ' + data.taskName + '?';

        if (useOldValues) {
            const oldName = modal.dataset.taskDetailsOldName;
            const oldDescription = modal.dataset.taskDetailsOldDescription;
            const oldStatus = modal.dataset.taskDetailsOldStatus;

            if (oldName !== undefined) {
                nameInput.value = oldName;
            }

            if (oldDescription !== undefined) {
                descriptionInput.value = oldDescription;
            }

            if (statusValues.includes(oldStatus)) {
                statusSelect.value = oldStatus;
            }
        }

        if (!modal.open) {
            modal.showModal();
        }

        nameInput.focus();
    };

    closeButtons.forEach((button) => {
        button.addEventListener('click', close);
    });

    deleteButton.addEventListener('click', () => {
        deleteSubmit.dataset.confirmMessage = deleteButton.dataset.confirmMessage || '';
        deleteSubmit.dataset.confirmTarget = '#app-confirm-dialog';
        deleteSubmit.dataset.confirmLabel = 'Delete task';
        deleteSubmit.dataset.confirmSubmit = 'true';
        deleteSubmit.click();
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            close();
        }
    });

    modal.addEventListener('cancel', (event) => {
        event.preventDefault();
        close();
    });

    modal.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const focusable = focusableElements();

        if (!focusable.length) {
            return;
        }

        const currentIndex = focusable.indexOf(document.activeElement);
        const nextIndex = event.shiftKey
            ? (currentIndex <= 0 ? focusable.length - 1 : currentIndex - 1)
            : (currentIndex === -1 || currentIndex === focusable.length - 1 ? 0 : currentIndex + 1);

        event.preventDefault();
        focusable[nextIndex].focus();
    });

    modal.addEventListener('close', () => {
        const trigger = lastTrigger;
        const restoreId = modal.dataset.taskDetailsRestoreId;
        const restoreKind = modal.dataset.taskDetailsRestoreKind;

        lastTrigger = null;

        window.setTimeout(() => {
            let restoreTrigger = trigger;

            if (!(restoreTrigger instanceof HTMLElement) || !document.contains(restoreTrigger)) {
                const selector = restoreKind === 'title'
                    ? '[data-kanban-task-card][data-task-id="' + restoreId + '"] [data-task-details-title]'
                    : '[data-task-details-trigger][data-task-id="' + restoreId + '"]';

                restoreTrigger = document.querySelector(selector);
            }

            if (restoreTrigger instanceof HTMLElement && document.contains(restoreTrigger)) {
                restoreTrigger.focus({ preventScroll: true });
            }
        }, 0);
    });

    document.addEventListener('click', (event) => {
        const target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        const listTrigger = target.closest('button[data-task-details-trigger]');

        if (listTrigger) {
            open(listTrigger);
            return;
        }

        const card = target.closest('[data-kanban-task-card]');

        if (!card) {
            return;
        }

        const board = card.closest('[data-kanban-board]');
        const lastDragAt = Number(board?.dataset.kanbanLastDragAt || 0);
        const isRecentlyDragged = lastDragAt > 0 && Date.now() - lastDragAt < 400;

        if (isRecentlyDragged || board?.dataset.kanbanDragging === 'true') {
            return;
        }

        if (target.closest('[data-kanban-action-menu], button, a, input, select, textarea, summary, details, form')) {
            if (target.closest('[data-task-details-title]')) {
                open(card.querySelector('[data-task-details-title]') || card);
            }

            return;
        }

        open(card);
    });

    if (modal.dataset.taskDetailsReopen === 'true') {
        const reopenId = modal.dataset.taskDetailsReopenId;
        const trigger = document.querySelector(
            '[data-task-details-trigger][data-task-id="' + reopenId + '"]',
        );

        if (trigger) {
            open(trigger, true);
        }
    }
};

const initializeTaskSearch = () => {
    const container = document.querySelector('[data-task-search]');
    const input = document.querySelector('[data-task-search-input]');
    const results = document.querySelector('[data-task-search-results]');
    const status = document.querySelector('[data-task-search-status]');
    const list = document.querySelector('[data-task-search-list]');

    if (
        !(container instanceof HTMLElement) ||
        !(input instanceof HTMLInputElement) ||
        !(results instanceof HTMLElement) ||
        !(status instanceof HTMLElement) ||
        !(list instanceof HTMLUListElement)
    ) {
        return;
    }

    let debounceTimer = null;
    let activeRequest = null;
    let requestSequence = 0;
    let isOpen = false;

    const setStatus = (message) => {
        status.textContent = message;
        status.classList.toggle('hidden', !message);
    };

    const setOpen = (open, restoreFocus = false) => {
        isOpen = open;
        results.classList.toggle('hidden', !isOpen);
        results.setAttribute('aria-hidden', String(!isOpen));
        input.setAttribute('aria-expanded', String(isOpen));

        if (!isOpen) {
            list.replaceChildren();
            setStatus('');
        }

        if (restoreFocus) {
            input.focus();
        }
    };

    const getItems = () => [...list.querySelectorAll('[data-task-search-item]')];

    const focusItem = (index) => {
        const items = getItems();

        if (!items.length) {
            return;
        }

        const nextIndex = Math.max(0, Math.min(index, items.length - 1));
        items[nextIndex].focus();
    };

    const workspaceUrl = (projectId) => {
        const numericProjectId = Number(projectId);

        if (!Number.isSafeInteger(numericProjectId) || numericProjectId < 1) {
            return null;
        }

        const template = input.dataset.workspaceUrlTemplate;

        if (typeof template === 'string' && template.includes('__PROJECT__')) {
            const url = new URL(
                template.replace('__PROJECT__', String(numericProjectId)),
                window.location.origin,
            );
            url.searchParams.set('view', 'board');

            return url.toString();
        }

        const url = new URL(input.dataset.workspaceUrl || '/', window.location.origin);
        url.searchParams.set('project', String(numericProjectId));
        url.searchParams.set('view', 'board');

        return url.toString();
    };

    const renderResults = (tasks) => {
        list.replaceChildren();

        if (!tasks.length) {
            setStatus('No matching tasks.');
            return;
        }

        setStatus('');

        tasks.forEach((task) => {
            const href = workspaceUrl(task.project_id);

            if (!href || typeof task.name !== 'string' || typeof task.project_name !== 'string') {
                return;
            }

            const item = document.createElement('li');
            const link = document.createElement('a');
            const name = document.createElement('span');
            const metadata = document.createElement('span');

            link.href = href;
            link.dataset.taskSearchItem = 'true';
            link.setAttribute('role', 'option');
            link.setAttribute('tabindex', '-1');
            link.className = 'block px-4 py-3 transition hover:bg-slate-50 focus-visible:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#2563EB]';

            name.className = 'block truncate text-sm font-semibold text-slate-900';
            name.textContent = task.name;

            metadata.className = 'mt-1 block truncate text-xs text-slate-500';
            metadata.textContent = `${task.project_name} · ${String(task.status || '').replace(/^./, (character) => character.toUpperCase())} · Priority ${String(task.priority)}`;

            link.append(name, metadata);
            item.append(link);
            list.append(item);
        });

        if (!list.children.length) {
            setStatus('No matching tasks.');
        }
    };

    const search = async () => {
        const query = input.value.trim();

        if (!query) {
            setOpen(false);
            return;
        }

        const sequence = ++requestSequence;
        activeRequest?.abort();
        activeRequest = new AbortController();

        setOpen(true);
        list.replaceChildren();
        setStatus('Searching tasks...');

        try {
            const url = new URL(input.dataset.searchUrl || '/tasks/search', window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: activeRequest.signal,
            });

            if (sequence !== requestSequence) {
                return;
            }

            if (!response.ok) {
                throw new Error('Search request failed.');
            }

            const payload = await response.json();

            if (sequence !== requestSequence) {
                return;
            }

            renderResults(Array.isArray(payload.results) ? payload.results : []);
        } catch (error) {
            if (error.name === 'AbortError' || sequence !== requestSequence) {
                return;
            }

            list.replaceChildren();
            setStatus('Unable to search tasks. Please try again.');
        }
    };

    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);

        if (!input.value.trim()) {
            activeRequest?.abort();
            requestSequence += 1;
            setOpen(false);
            return;
        }

        setOpen(true);
        list.replaceChildren();
        setStatus('Searching tasks...');
        debounceTimer = window.setTimeout(search, 250);
    });

    input.addEventListener('keydown', (event) => {
        const items = getItems();

        if (event.key === 'Escape' && isOpen) {
            event.preventDefault();
            activeRequest?.abort();
            requestSequence += 1;
            setOpen(false, true);
        }

        if (event.key === 'ArrowDown' && isOpen && items.length) {
            event.preventDefault();
            focusItem(0);
        }
    });

    results.addEventListener('keydown', (event) => {
        const items = getItems();
        const currentIndex = items.indexOf(document.activeElement);

        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false, true);
            return;
        }

        if (!items.length || !['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
            return;
        }

        event.preventDefault();

        if (event.key === 'Home') {
            focusItem(0);
            return;
        }

        if (event.key === 'End') {
            focusItem(items.length - 1);
            return;
        }

        const nextIndex = event.key === 'ArrowDown'
            ? (currentIndex + 1) % items.length
            : (currentIndex - 1 + items.length) % items.length;
        focusItem(nextIndex);
    });

    document.addEventListener('click', (event) => {
        if (isOpen && !container.contains(event.target)) {
            setOpen(false);
        }
    });
};

const initializeSettingsDropdown = () => {
    const toggle = document.querySelector('[data-settings-toggle]');
    const menu = document.querySelector('[data-settings-menu]');
    const chevron = document.querySelector('[data-settings-chevron]');

    if (!(toggle instanceof HTMLButtonElement) || !(menu instanceof HTMLElement)) {
        return;
    }

    let isOpen = false;

    const setOpen = (open, returnFocus = false) => {
        isOpen = open;
        toggle.setAttribute('aria-expanded', String(isOpen));
        menu.classList.toggle('hidden', !isOpen);
        menu.setAttribute('aria-hidden', String(!isOpen));
        chevron?.classList.toggle('rotate-180', isOpen);

        if (!isOpen && returnFocus) {
            toggle.focus();
        }
    };

    const focusFirstItem = () => {
        menu.querySelector('[data-settings-item]')?.focus();
    };

    toggle.addEventListener('click', () => {
        setOpen(!isOpen);
    });

    toggle.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            focusFirstItem();
        }

        if (event.key === 'Escape' && isOpen) {
            event.preventDefault();
            setOpen(false, true);
        }
    });

    menu.addEventListener('keydown', (event) => {
        const items = [...menu.querySelectorAll('[data-settings-item]')];
        const currentIndex = items.indexOf(document.activeElement);

        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false, true);
            return;
        }

        if (!items.length || !['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
            return;
        }

        event.preventDefault();

        if (event.key === 'Home') {
            items[0].focus();
            return;
        }

        if (event.key === 'End') {
            items.at(-1).focus();
            return;
        }

        const direction = event.key === 'ArrowDown' ? 1 : -1;
        const nextIndex = (currentIndex + direction + items.length) % items.length;
        items[nextIndex].focus();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen) {
            setOpen(false, true);
        }
    });
};

const initializeAccountDropdown = () => {
    const container = document.querySelector('[data-account-menu-container]');
    const toggle = document.querySelector('[data-account-menu-toggle]');
    const menu = document.querySelector('[data-account-menu]');

    if (
        !(container instanceof HTMLElement) ||
        !(toggle instanceof HTMLButtonElement) ||
        !(menu instanceof HTMLElement)
    ) {
        return;
    }

    let isOpen = false;

    const setOpen = (open, returnFocus = false) => {
        isOpen = open;
        toggle.setAttribute('aria-expanded', String(isOpen));
        menu.classList.toggle('hidden', !isOpen);
        menu.setAttribute('aria-hidden', String(!isOpen));

        if (!isOpen && returnFocus) {
            toggle.focus();
        }
    };

    const focusFirstItem = () => {
        menu.querySelector('[data-account-menu-item]')?.focus();
    };

    toggle.addEventListener('click', () => {
        setOpen(!isOpen);
    });

    toggle.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setOpen(true);
            focusFirstItem();
        }

        if (event.key === 'Escape' && isOpen) {
            event.preventDefault();
            setOpen(false, true);
        }
    });

    menu.addEventListener('keydown', (event) => {
        const items = [...menu.querySelectorAll('[data-account-menu-item]')];
        const currentIndex = items.indexOf(document.activeElement);

        if (event.key === 'Escape') {
            event.preventDefault();
            setOpen(false, true);
            return;
        }

        if (!items.length || !['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
            return;
        }

        event.preventDefault();

        if (event.key === 'Home') {
            items[0].focus();
            return;
        }

        if (event.key === 'End') {
            items.at(-1).focus();
            return;
        }

        const direction = event.key === 'ArrowDown' ? 1 : -1;
        const nextIndex = (currentIndex + direction + items.length) % items.length;
        items[nextIndex].focus();
    });

    document.addEventListener('click', (event) => {
        if (isOpen && !container.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen) {
            setOpen(false, true);
        }
    });
};

const initializeSidebarToggle = () => {
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    if (!(toggle instanceof HTMLButtonElement) || !(sidebar instanceof HTMLElement)) {
        return;
    }

    const mobileQuery = window.matchMedia('(max-width: 1023px)');
    let desktopCollapsed = false;
    let mobileOpen = false;

    const isMobile = () => mobileQuery.matches;

    const updateState = () => {
        const mobile = isMobile();

        sidebar.dataset.collapsed = String(!mobile && desktopCollapsed);
        sidebar.dataset.mobileOpen = String(mobile && mobileOpen);
        sidebar.style.width = !mobile && desktopCollapsed ? '0px' : '240px';
        sidebar.classList.toggle('border-r', mobile || !desktopCollapsed);
        sidebar.classList.toggle('max-lg:-translate-x-full', mobile && !mobileOpen);
        sidebar.setAttribute('aria-hidden', String(mobile && !mobileOpen));
        sidebar.inert = mobile && !mobileOpen;

        if (backdrop instanceof HTMLButtonElement) {
            backdrop.classList.toggle('hidden', !mobile || !mobileOpen);
            backdrop.setAttribute('aria-hidden', String(!mobile || !mobileOpen));
        }

        toggle.setAttribute('aria-expanded', String(mobile ? mobileOpen : !desktopCollapsed));
        document.body.classList.toggle('overflow-hidden', mobile && mobileOpen);
    };

    const closeMobileSidebar = (returnFocus = true) => {
        mobileOpen = false;
        updateState();

        if (returnFocus) {
            toggle.focus();
        }
    };

    toggle.addEventListener('click', () => {
        if (isMobile()) {
            mobileOpen = !mobileOpen;
        } else {
            desktopCollapsed = !desktopCollapsed;
        }

        updateState();

        if (isMobile() && mobileOpen) {
            sidebar.focus();
        }
    });

    backdrop?.addEventListener('click', () => closeMobileSidebar());

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isMobile() && mobileOpen) {
            closeMobileSidebar();
        }
    });

    const handleViewportChange = () => {
        mobileOpen = false;
        updateState();
    };

    if (typeof mobileQuery.addEventListener === 'function') {
        mobileQuery.addEventListener('change', handleViewportChange);
    } else {
        mobileQuery.addListener(handleViewportChange);
    }

    updateState();
};

document.addEventListener('DOMContentLoaded', () => {
    dismissAlerts();
    initializeConfirmationDialogs();
    initializeProjectSelectors();
    initializeSubmitGuards();
    initializeTaskCreateModal();
    initializeTaskDetailsModal();
    initializeTaskSearch();
    initializeSettingsDropdown();
    initializeAccountDropdown();
    initializeSidebarToggle();
    initializeTaskReordering();
    initializeKanbanBoards();
});
