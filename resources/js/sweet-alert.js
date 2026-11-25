import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

const classNames = {
    popup: 'washlog-swal-popup',
    title: 'washlog-swal-title',
    htmlContainer: 'washlog-swal-content',
    confirmButton: 'washlog-swal-confirm',
    cancelButton: 'washlog-swal-cancel',
};

const toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
    customClass: {
        popup: 'washlog-swal-toast',
        title: 'washlog-swal-toast-title',
    },
});

const notificationIcons = {
    success: 'success',
    error: 'error',
    warning: 'warning',
};

const scrollRestoreStorageKey = 'washlog:confirmed-form-scroll';

const restoreScrollAfterRedirect = () => {
    let savedPosition;

    try {
        const serializedPosition = window.sessionStorage.getItem(scrollRestoreStorageKey);

        if (!serializedPosition) {
            return;
        }

        window.sessionStorage.removeItem(scrollRestoreStorageKey);
        savedPosition = JSON.parse(serializedPosition);
    } catch {
        return;
    }

    if (savedPosition.url !== window.location.href || !Number.isFinite(savedPosition.scrollY)) {
        return;
    }

    requestAnimationFrame(() => {
        const maximumScrollY = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        const scrollY = Math.min(Math.max(0, savedPosition.scrollY), maximumScrollY);

        window.scrollTo({ top: scrollY, left: 0, behavior: 'instant' });
    });
};

const saveScrollForSamePageReturn = (form, scrollY) => {
    if (!form.dataset.swalScrollReturn) {
        return;
    }

    try {
        const currentUrl = new URL(window.location.href);
        const returnUrl = new URL(form.dataset.swalScrollReturn, currentUrl.origin);

        if (returnUrl.origin !== currentUrl.origin || returnUrl.href !== currentUrl.href) {
            return;
        }

        window.sessionStorage.setItem(scrollRestoreStorageKey, JSON.stringify({
            url: returnUrl.href,
            scrollY,
        }));
    } catch {
        // Scroll restoration is an enhancement; form submission must continue if storage is unavailable.
    }
};

const showNotification = (type, message) => {
    if (typeof message !== 'string' || message.trim() === '') {
        return Promise.resolve();
    }

    return toast.fire({
        icon: notificationIcons[type] ?? notificationIcons.success,
        title: message,
    });
};

const showConfirmation = async ({
    title = 'Konfirmasi tindakan',
    text = 'Apakah Anda yakin ingin melanjutkan?',
    confirmButtonText = 'Ya, lanjutkan',
    cancelButtonText = 'Batal',
    dangerous = false,
} = {}) => {
    const activeElement = document.activeElement;
    const returnFocusTarget = activeElement instanceof HTMLElement
        && activeElement !== document.body
        && activeElement !== document.documentElement
        ? activeElement
        : null;
    const result = await Swal.fire({
        title,
        text,
        icon: dangerous ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText,
        cancelButtonText,
        reverseButtons: true,
        focusCancel: true,
        returnFocus: false,
        buttonsStyling: false,
        customClass: {
            ...classNames,
            confirmButton: dangerous ? 'washlog-swal-danger' : classNames.confirmButton,
        },
    });

    if (returnFocusTarget?.isConnected) {
        returnFocusTarget.focus({ preventScroll: true });
    }

    return result.isConfirmed;
};

export const WashlogAlerts = Object.freeze({
    success: (message) => showNotification('success', message),
    error: (message) => showNotification('error', message),
    warning: (message) => showNotification('warning', message),
    confirm: (options) => showConfirmation(options),
    dangerous: (options = {}) => showConfirmation({ ...options, dangerous: true }),
});

const initializeWashlogAlerts = () => {
    const initializationKey = Symbol.for('washlog.sweet-alert.initialized');

    if (window[initializationKey]) {
        return;
    }

    window[initializationKey] = true;
    window.WashlogAlerts = WashlogAlerts;
    restoreScrollAfterRedirect();

    const pendingForms = new WeakSet();
    const pendingLivewireConfirmations = new WeakSet();
    const livewireConfirmationActions = {
        updateOrderStatus: (component, trigger) => {
            const form = trigger.closest('form');
            const status = form?.querySelector('[name="status"]')?.value;
            const note = form?.querySelector('[name="note"]')?.value ?? null;

            if (!form || !status) {
                return null;
            }

            return () => component.updateStatus(status, note);
        },
        deleteCustomer: (component, trigger) => {
            const customerId = Number(trigger.dataset.swalCustomerId);

            if (!Number.isSafeInteger(customerId) || customerId < 1) {
                return null;
            }

            return () => component.deleteCustomer(customerId);
        },
        deleteService: (component, trigger) => {
            const serviceId = Number(trigger.dataset.swalServiceId);

            if (!Number.isSafeInteger(serviceId) || serviceId < 1) {
                return null;
            }

            return () => component.deleteService(serviceId);
        },
        logout: (component) => () => component.logout(),
        setServiceStatus: (component, trigger) => {
            const serviceId = Number(trigger.dataset.swalServiceId);
            const isActive = trigger.dataset.swalServiceStatus === 'true';

            if (!Number.isSafeInteger(serviceId) || serviceId < 1) {
                return null;
            }

            return () => component.setServiceStatus(serviceId, isActive);
        },
        deactivateCashier: (component, trigger) => {
            const cashierId = Number(trigger.dataset.swalCashierId);

            if (!Number.isSafeInteger(cashierId) || cashierId < 1) {
                return null;
            }

            return () => component.deactivateCashier(cashierId);
        },
        restoreCashier: (component, trigger) => {
            const cashierId = Number(trigger.dataset.swalCashierId);

            if (!Number.isSafeInteger(cashierId) || cashierId < 1) {
                return null;
            }

            return () => component.restoreCashier(cashierId);
        },
    };

    document.addEventListener('click', async (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('[data-swal-livewire-action]')
            : null;
        const actionName = trigger?.dataset.swalLivewireAction;

        if (!(trigger instanceof HTMLButtonElement) || !Object.hasOwn(livewireConfirmationActions, actionName)) {
            return;
        }

        event.preventDefault();

        if (pendingLivewireConfirmations.has(trigger)) {
            return;
        }

        const componentElement = trigger.closest('[wire\\:id]');
        const componentId = componentElement?.getAttribute('wire:id');
        const component = componentId ? window.Livewire?.find(componentId) : null;
        const executeConfirmedAction = livewireConfirmationActions[actionName](component, trigger);

        if (!component || !executeConfirmedAction) {
            return;
        }

        pendingLivewireConfirmations.add(trigger);

        try {
            const confirmationStatus = trigger.dataset.swalConfirmWhen;
            const selectedStatus = trigger.closest('form')?.querySelector('[name="status"]')?.value;
            let confirmed = true;

            if (confirmationStatus === undefined || selectedStatus === confirmationStatus) {
                confirmed = await showConfirmation({
                    title: trigger.dataset.swalTitle || 'Konfirmasi tindakan',
                    text: trigger.dataset.swalConfirm || 'Apakah Anda yakin ingin melanjutkan?',
                    confirmButtonText: trigger.dataset.swalConfirmButton || 'Ya, lanjutkan',
                    cancelButtonText: trigger.dataset.swalCancelButton || 'Batal',
                    dangerous: trigger.dataset.swalDanger === 'true',
                });
            }

            if (confirmed) {
                await executeConfirmedAction();
            }
        } finally {
            pendingLivewireConfirmations.delete(trigger);
        }
    }, true);

    document.addEventListener('submit', async (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.matches('[data-swal-confirm]')) {
            return;
        }

        const initialScrollY = window.scrollY;

        if (form.dataset.swalConfirmed === 'true') {
            delete form.dataset.swalConfirmed;

            return;
        }

        event.preventDefault();

        if (pendingForms.has(form)) {
            return;
        }

        pendingForms.add(form);

        try {
            const confirmed = await showConfirmation({
                title: form.dataset.swalTitle || 'Konfirmasi tindakan',
                text: form.dataset.swalConfirm,
                confirmButtonText: form.dataset.swalConfirmButton || 'Ya, lanjutkan',
                cancelButtonText: form.dataset.swalCancelButton || 'Batal',
                dangerous: form.dataset.swalDanger === 'true',
            });

            if (!confirmed) {
                return;
            }

            saveScrollForSamePageReturn(form, initialScrollY);

            form.dataset.swalConfirmed = 'true';

            const submitter = event.submitter instanceof HTMLButtonElement || event.submitter instanceof HTMLInputElement
                ? event.submitter
                : undefined;

            if (submitter) {
                form.requestSubmit(submitter);
            } else {
                form.requestSubmit();
            }

            delete form.dataset.swalConfirmed;
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
                button.disabled = true;
            });
        } finally {
            pendingForms.delete(form);
        }
    }, true);

    const processFlashMessages = () => {
        const flashMessages = Array.from(document.querySelectorAll('[data-swal-flash]'));

        if (flashMessages.length === 0) {
            return;
        }

        const priority = { error: 3, warning: 2, success: 1, status: 1 };
        const messageType = flashMessages.reduce((selectedType, element) => {
            const candidateType = element.dataset.swalFlash;

            return (priority[candidateType] ?? 0) > (priority[selectedType] ?? 0)
                ? candidateType
                : selectedType;
        }, 'success');
        const message = flashMessages
            .map((element) => element.textContent.trim())
            .filter(Boolean)
            .join(' ');

        flashMessages.forEach((element) => element.remove());
        document.querySelector('[data-swal-flash-group]')?.remove();

        showNotification(messageType, message);
    };

    document.addEventListener('livewire:navigated', processFlashMessages);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', processFlashMessages, { once: true });
    } else {
        processFlashMessages();
    }

    let removeLivewireAlertListener = null;

    const bindLivewireAlertListener = () => {
        if (removeLivewireAlertListener || typeof window.Livewire?.on !== 'function') {
            return;
        }

        removeLivewireAlertListener = window.Livewire.on('washlog-alert', ({ type, message } = {}) => {
            if (['success', 'error', 'warning'].includes(type)) {
                showNotification(type, message);
            }
        });
    };

    document.addEventListener('livewire:init', bindLivewireAlertListener);
    window.addEventListener('pageshow', bindLivewireAlertListener);
    window.addEventListener('pagehide', () => {
        removeLivewireAlertListener?.();
        removeLivewireAlertListener = null;
    });

    bindLivewireAlertListener();
};

export default initializeWashlogAlerts;
