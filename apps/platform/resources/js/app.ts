import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import AuthSplitLayout from '@/layouts/auth/AuthSplitLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { trackAppInstallation } from '@/lib/appInstallation';
import { initializeFlashToast } from '@/lib/flashToast';

if (typeof window !== 'undefined') trackAppInstallation();

const appName = 'Amada Vida';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'Welcome':
                return null;
            case name === 'auth/Login':
            case name === 'FirstContact':
                return AuthSplitLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            default:
                return AppLayout;
        }
    },
    withApp: (app) => {
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#692a85',
    },
});

// This will listen for flash toast data from the server...
initializeFlashToast();

if (
    import.meta.env.PROD &&
    typeof window !== 'undefined' &&
    'serviceWorker' in navigator
) {
    const worker = document.querySelector<HTMLMetaElement>(
        'meta[name="service-worker"]',
    );

    if (worker?.content) {
        void navigator.serviceWorker
            .register(worker.content)
            .catch((error: unknown) => {
                console.warn(
                    'No se pudo iniciar la aplicación instalable.',
                    error,
                );
            });
    }
}
