document.addEventListener('DOMContentLoaded', () => {
    // Tras un envío con errores, el foco va al resumen para que el lector de pantalla y el teclado lo encuentren (WCAG 3.3.1).
    const errorSummary = document.getElementById('resumen-errores');
    if (errorSummary instanceof HTMLElement) {
        errorSummary.focus();
    }

    const triggers = document.querySelectorAll('[data-confirm-dialog]');

    triggers.forEach((button) => {
        const dialogId = button.getAttribute('data-confirm-dialog');
        if (!dialogId) {
            return;
        }

        const dialog = document.getElementById(dialogId);
        if (!(dialog instanceof HTMLDialogElement) || typeof dialog.showModal !== 'function') {
            return;
        }

        const form = button.closest('form');
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                return;
            }

            event.preventDefault();
            dialog.returnValue = '';

            const messageTarget = dialog.querySelector('[data-confirm-message]');
            if (messageTarget) {
                messageTarget.textContent = button.getAttribute('data-confirm-text') ?? '¿Confirmas esta acción?';
            }

            const confirmButton = dialog.querySelector('[data-confirm-accept]');
            if (confirmButton instanceof HTMLButtonElement) {
                confirmButton.textContent = button.getAttribute('data-confirm-action-label') ?? 'Confirmar';
            }

            dialog.addEventListener(
                'close',
                () => {
                    if (dialog.returnValue === 'confirm') {
                        form.dataset.confirmed = 'true';
                        form.requestSubmit();
                    }
                },
                { once: true },
            );

            dialog.showModal();
        });
    });
});
