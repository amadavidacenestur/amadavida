import { ref, shallowRef } from 'vue';

interface InstallPrompt extends Event {
    prompt(): Promise<void>;
    userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

export const installPrompt = shallowRef<InstallPrompt>();
export const appInstalled = ref(false);

export function trackAppInstallation() {
    const standalone = window.matchMedia('(display-mode: standalone)');
    const syncDisplayMode = () => {
        appInstalled.value =
            standalone.matches ||
            (navigator as Navigator & { standalone?: boolean }).standalone ===
                true;
    };

    syncDisplayMode();
    standalone.addEventListener('change', syncDisplayMode);
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt.value = event as InstallPrompt;
    });
    window.addEventListener('appinstalled', () => {
        appInstalled.value = true;
        installPrompt.value = undefined;
    });
}

export async function installApp() {
    const prompt = installPrompt.value;
    if (!prompt) return;

    try {
        await prompt.prompt();
        if ((await prompt.userChoice).outcome === 'accepted') {
            appInstalled.value = true;
        }
    } finally {
        installPrompt.value = undefined;
    }
}
