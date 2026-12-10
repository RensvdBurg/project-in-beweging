// Admin-dashboard: bevestiging bij verwijderen en voorbeeld van de challenge-afbeelding.
(() => {
    // ===== Filter op activiteitsmeldingen =====
    const reportFilter = document.querySelector('[data-admin-report-filter]');

    if (reportFilter instanceof HTMLFormElement) {
        const dropdown = reportFilter.querySelector('[data-admin-report-filter-dropdown]');
        const currentLabel = dropdown?.querySelector('[data-admin-report-filter-current]');
        const summary = dropdown?.querySelector('summary');
        const options = reportFilter.querySelectorAll('[data-admin-report-filter-option]');

        options.forEach((option) => {
            if (!(option instanceof HTMLInputElement)) {
                return;
            }

            option.addEventListener('change', () => {
                if (!option.checked || !currentLabel || !(summary instanceof HTMLElement)) {
                    return;
                }

                const label = option.dataset.label;

                if (!label) {
                    return;
                }

                currentLabel.textContent = label;
                summary.setAttribute('aria-label', `Toon meldingen: ${label}`);
                options.forEach((candidate) => {
                    if (!(candidate instanceof HTMLInputElement)) {
                        return;
                    }

                    candidate.closest('.admin-glass-option')?.classList.toggle('is-active', candidate.checked);
                });
            });
        });
    }

    // ===== Bevestigen =====
    // Formulieren met data-confirm vragen eerst om bevestiging in een <dialog>.
    // Zonder JavaScript wordt het formulier gewoon verstuurd.
    const dialog = document.getElementById('admin-confirm-dialog');
    const message = document.getElementById('admin-confirm-message');
    const okButton = document.getElementById('admin-confirm-ok');
    const cancelButton = document.getElementById('admin-confirm-cancel');
    let pendingForm = null;

    if (dialog instanceof HTMLDialogElement && message && okButton && cancelButton) {
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                pendingForm = form;
                message.textContent = form.dataset.confirm ?? '';
                dialog.showModal();
            });
        });

        okButton.addEventListener('click', () => {
            const form = pendingForm;
            pendingForm = null;
            dialog.close();
            // submit() slaat het submit-event over, dus geen tweede dialoog.
            form?.submit();
        });

        cancelButton.addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => {
            pendingForm = null;
        });

        // Klik naast de dialoog = annuleren.
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    }

    // ===== Grafieken: tooltip bij hover en toetsenbordfocus (partials/bar-chart.blade.php) =====
    document.querySelectorAll('[data-bar-chart]').forEach((chart) => {
        const tooltip = chart.querySelector('.admin-chart-tooltip');
        const valueEl = tooltip?.querySelector('[data-tooltip-value]');
        const labelEl = tooltip?.querySelector('[data-tooltip-label]');
        const area = tooltip?.parentElement;

        if (!tooltip || !valueEl || !labelEl || !area) {
            return;
        }

        const show = (slot) => {
            // textContent: labels komen uit de database, nooit als HTML invoegen.
            valueEl.textContent = slot.dataset.value ?? '';
            labelEl.textContent = slot.dataset.label ?? '';
            tooltip.classList.remove('hidden');

            const areaBox = area.getBoundingClientRect();
            const slotBox = slot.getBoundingClientRect();
            const half = tooltip.offsetWidth / 2;
            const center = slotBox.left - areaBox.left + slotBox.width / 2;

            // Binnen de grafiek houden.
            tooltip.style.left = `${Math.min(Math.max(center, half), areaBox.width - half)}px`;
            tooltip.style.top = `${-tooltip.offsetHeight - 6}px`;
        };

        const hide = () => tooltip.classList.add('hidden');

        chart.querySelectorAll('.admin-chart-slot').forEach((slot) => {
            slot.addEventListener('pointerenter', () => show(slot));
            slot.addEventListener('focus', () => show(slot));
            slot.addEventListener('pointerleave', hide);
            slot.addEventListener('blur', hide);
        });
    });

    // ===== Voorbeeld van een mededeling bijwerken tijdens het typen (announcements/form) =====
    [['[data-preview-title]', '[data-preview-title-out]', 'Mededeling'], ['[data-preview-message]', '[data-preview-message-out]', 'Je bericht verschijnt hier.']]
        .forEach(([inputSelector, outputSelector, fallback]) => {
            const input = document.querySelector(inputSelector);
            const output = document.querySelector(outputSelector);

            if (!input || !output) {
                return;
            }

            input.addEventListener('input', () => {
                output.textContent = input.value.trim() || fallback;
            });
        });

    // ===== Afbeeldingsvoorbeeld =====
    document.querySelectorAll('input[data-image-preview]').forEach((input) => {
        const preview = document.getElementById(input.dataset.imagePreview ?? '');

        if (!(input instanceof HTMLInputElement) || !(preview instanceof HTMLImageElement)) {
            return;
        }

        const update = () => {
            const value = input.value.trim();

            if (value === '') {
                preview.classList.add('hidden');
                return;
            }

            preview.src = /^https?:\/\//i.test(value)
                ? value
                : (input.dataset.assetBase ?? '/').replace(/\/?$/, '/') + value.replace(/^\/+/, '');
            preview.classList.remove('hidden');
        };

        input.addEventListener('change', update);
        preview.addEventListener('error', () => preview.classList.add('hidden'));
        preview.addEventListener('load', () => preview.classList.remove('hidden'));
    });
})();
