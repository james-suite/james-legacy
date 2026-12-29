const serializeForm = (form) => {
    const entries = [];
    const data = new FormData(form);

    for (const [key, value] of data.entries()) {
        if (key === '_token') {
            continue;
        }

        if (value instanceof File) {
            entries.push([key, `${value.name}:${value.size}:${value.lastModified}`]);
        } else {
            entries.push([key, value]);
        }
    }

    return JSON.stringify(entries);
};

export default function initUnsavedChangesGuard() {
    const forms = [...document.querySelectorAll('form[data-warn-unsaved]')];

    if (forms.length === 0) {
        return;
    }

    const tracked = forms.map((form) => {
        const state = {
            form,
            initial: null,
            interacted: false,
            submitting: false,
        };

        const captureInitial = () => {
            if (state.initial === null) {
                state.initial = serializeForm(form);
            }
        };

        const markInteracted = () => {
            captureInitial();
            state.interacted = true;
        };

        // Capture baseline right before the user's first interaction (post-Alpine init)
        form.addEventListener('pointerdown', captureInitial, { capture: true });
        form.addEventListener('keydown', captureInitial, { capture: true });
        form.addEventListener('focusin', captureInitial, { capture: true });

        form.addEventListener('input', markInteracted);
        form.addEventListener('change', markInteracted);
        form.addEventListener('click', (event) => {
            if (event.target.closest('button')) {
                markInteracted();
            }
        });
        form.addEventListener('submit', (event) => {
            if (!event.defaultPrevented) {
                state.submitting = true;
            }
        });

        window.addEventListener('load', () => {
            setTimeout(captureInitial, 100);
        });

        return state;
    });

    window.addEventListener('beforeunload', (event) => {
        const hasPendingChanges = tracked.some(
            (state) =>
                !state.submitting &&
                state.interacted &&
                state.initial !== null &&
                serializeForm(state.form) !== state.initial,
        );

        if (!hasPendingChanges) {
            return;
        }

        event.preventDefault();
        event.returnValue = '';
    });
}
