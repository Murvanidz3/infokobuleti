/**
 * Installable app: registers the service worker (offline page, push) when the layout enables the
 * PWA. No "add to home screen" popup is shown.
 */
export function registerPwa() {
    const enabled = document.querySelector('meta[name="pwa"]')?.getAttribute('content') === '1';

    if (enabled && 'serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
        });
    }
}
