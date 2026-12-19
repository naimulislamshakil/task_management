import { initializeTaskReordering } from './task-reorder';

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

document.addEventListener('DOMContentLoaded', () => {
    dismissAlerts();
    initializeConfirmationDialogs();
    initializeProjectSelectors();
    initializeSubmitGuards();
    initializeTaskReordering();
});
