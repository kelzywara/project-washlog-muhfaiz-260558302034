import initializeWashlogAlerts from './sweet-alert.js';

initializeWashlogAlerts();

const sessionChangeChannel = typeof BroadcastChannel === 'function'
    ? new BroadcastChannel('washlog-session-change')
    : null;
let pageSessionIsStale = false;
let sessionExpiryBanner = null;
const sessionExpiryMessage = 'Sesi halaman ini sudah tidak berlaku. Muat ulang halaman dan masuk kembali jika diminta. Data yang belum disimpan mungkin perlu diisi kembali.';

const showSessionExpiryBanner = () => {
    if (sessionExpiryBanner?.isConnected) {
        return;
    }

    const banner = document.createElement('section');
    banner.className = 'fixed inset-x-4 top-4 z-[100] mx-auto flex max-w-2xl items-center justify-between gap-4 rounded-2xl border border-amber-300 bg-white p-4 text-slate-900 shadow-xl';
    banner.setAttribute('role', 'alert');

    const message = document.createElement('p');
    message.className = 'text-sm leading-6';
    message.textContent = sessionExpiryMessage;

    const actions = document.createElement('div');
    actions.className = 'flex shrink-0 items-center gap-2';

    const reloadButton = document.createElement('button');
    reloadButton.type = 'button';
    reloadButton.className = 'rounded-xl bg-wash-navy px-3 py-2 text-sm font-semibold text-white transition hover:opacity-90 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue';
    reloadButton.textContent = 'Muat Ulang';
    reloadButton.addEventListener('click', () => window.location.reload());

    const dismissButton = document.createElement('button');
    dismissButton.type = 'button';
    dismissButton.className = 'rounded-xl px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-wash-blue';
    dismissButton.textContent = 'Batal';
    dismissButton.addEventListener('click', () => banner.remove());

    actions.append(reloadButton, dismissButton);
    banner.append(message, actions);
    document.body.prepend(banner);
    sessionExpiryBanner = banner;
};

const markPageSessionStale = () => {
    pageSessionIsStale = true;

    if (typeof window.WashlogAlerts?.confirm !== 'function') {
        showSessionExpiryBanner();

        return;
    }

    window.WashlogAlerts.confirm({
        title: 'Sesi halaman sudah tidak berlaku',
        text: sessionExpiryMessage,
        confirmButtonText: 'Muat Ulang',
        cancelButtonText: 'Batal',
    }).then((shouldReload) => {
        if (shouldReload) {
            window.location.reload();

            return;
        }

        showSessionExpiryBanner();
    });
};

if (sessionChangeChannel) {
    sessionChangeChannel.addEventListener('message', (event) => {
        if (document.body.hasAttribute('data-session-protected') && event.data?.type === 'session-changed') {
            markPageSessionStale();
        }
    });

    window.addEventListener('washlog-session-changed', () => {
        sessionChangeChannel.postMessage({ type: 'session-changed' });
    });
}

const submittedComponents = new WeakSet();

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form instanceof HTMLFormElement && form.hasAttribute('wire:submit')) {
        const component = form.closest('[wire\\:id]');
        if (component) submittedComponents.add(component);
    }
});

document.addEventListener('livewire:init', () => {
    window.Livewire?.hook('morphed', ({ el }) => {
        if (!submittedComponents.delete(el)) return;

        const invalidInput = Array.from(el.querySelectorAll('[aria-invalid="true"]'))
            .find((input) => input.getClientRects().length && !input.disabled);
        invalidInput?.focus();
    });

    if (typeof window.Livewire?.interceptRequest !== 'function') {
        return;
    }

    window.Livewire.interceptRequest(({ request, onError }) => {
        if (pageSessionIsStale) {
            request.cancel();
            showSessionExpiryBanner();

            return;
        }

        onError(({ response, preventDefault }) => {
            if (response.status !== 419
                && (response.status !== 401 || !document.body.hasAttribute('data-session-protected'))) {
                return;
            }

            preventDefault();
            markPageSessionStale();
        });
    });
});
