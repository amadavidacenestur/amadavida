import { router } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { subscribe, unsubscribe } from '@/routes/notifications';

export interface PushDeviceSettings {
    publicKey: string | null;
    subscribedDevices: string[];
}

export function usePushDevice(
    settings: () => PushDeviceSettings,
    fromDashboard = false,
) {
    const ready = ref(false);
    const busy = ref(false);
    const message = ref('');
    const deviceHash = ref('');
    const pushEnabled = computed(() =>
        settings().subscribedDevices.includes(deviceHash.value),
    );

    async function rememberDevice(endpoint: string) {
        const hash = await crypto.subtle.digest(
            'SHA-256',
            new TextEncoder().encode(endpoint),
        );
        deviceHash.value = Array.from(new Uint8Array(hash), (byte) =>
            byte.toString(16).padStart(2, '0'),
        ).join('');
    }

    function decodeKey(key: string) {
        return Uint8Array.from(
            atob(key.replaceAll('-', '+').replaceAll('_', '/')),
            (character) => character.charCodeAt(0),
        );
    }

    function usesServerKey(subscription: PushSubscription, key: Uint8Array) {
        const existingKey = subscription.options.applicationServerKey;
        if (!existingKey) return true;
        const bytes = new Uint8Array(existingKey);
        return (
            bytes.length === key.length &&
            bytes.every((byte, i) => byte === key[i])
        );
    }

    onMounted(async () => {
        try {
            const registration = await browserSubscription();
            const subscription =
                await registration?.pushManager.getSubscription();
            const key = settings().publicKey;
            if (
                subscription &&
                key &&
                usesServerKey(subscription, decodeKey(key))
            ) {
                await rememberDevice(subscription.endpoint);
            }
        } catch {
            // A browser with push disabled has no active subscription to match.
        } finally {
            ready.value = true;
        }
    });

    async function browserSubscription() {
        if (!('serviceWorker' in navigator)) return undefined;
        return navigator.serviceWorker.getRegistration();
    }

    async function enablePush() {
        const publicKey = settings().publicKey;
        if (!publicKey) return;
        busy.value = true;
        message.value = '';

        try {
            if (
                !('serviceWorker' in navigator) ||
                !('PushManager' in window) ||
                !('Notification' in window)
            ) {
                throw new Error(
                    'Este navegador todavía no puede recibir avisos. Prueba desde la aplicación instalada.',
                );
            }

            if ((await Notification.requestPermission()) !== 'granted') {
                throw new Error(
                    'Permite las notificaciones en la configuración del navegador y vuelve a intentarlo.',
                );
            }

            const registration = await browserSubscription();
            if (!registration?.active) {
                throw new Error(
                    'Abre la aplicación instalada y vuelve a intentarlo.',
                );
            }

            const key = decodeKey(publicKey);
            let existing = await registration.pushManager.getSubscription();
            if (existing && !usesServerKey(existing, key)) {
                await existing.unsubscribe();
                existing = null;
            }
            const subscription =
                existing ??
                (await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: key.buffer,
                }));

            const data = subscription.toJSON();
            router.visit(subscribe(), {
                data: {
                    endpoint: subscription.endpoint,
                    keys: data.keys ?? {},
                    from_dashboard: fromDashboard,
                },
                preserveScroll: true,
                onSuccess: () => rememberDevice(subscription.endpoint),
                onError: () => {
                    message.value = 'No pudimos registrar este dispositivo.';
                },
                onFinish: () => {
                    busy.value = false;
                },
            });
        } catch (error) {
            message.value =
                error instanceof DOMException
                    ? 'No pudimos activar los avisos en este dispositivo.'
                    : error instanceof Error
                      ? error.message
                      : 'No pudimos activar los avisos.';
            busy.value = false;
        }
    }

    async function disablePush() {
        busy.value = true;
        message.value = '';

        const registration = await browserSubscription().catch(() => undefined);
        const subscription = await registration?.pushManager
            .getSubscription()
            .catch(() => null);

        router.visit(unsubscribe(), {
            data: { endpoint: subscription?.endpoint ?? null },
            preserveScroll: true,
            onSuccess: async () => {
                deviceHash.value = '';
                await subscription?.unsubscribe().catch(() => undefined);
            },
            onError: () => {
                message.value = 'No pudimos desconectar este dispositivo.';
            },
            onFinish: () => {
                busy.value = false;
            },
        });
    }
    return { busy, ready, message, pushEnabled, enablePush, disablePush };
}
