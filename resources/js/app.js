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
    initializeSettingsDropdown();
    initializeAccountDropdown();
    initializeSidebarToggle();
    initializeTaskReordering();
    initializeKanbanBoards();
});
