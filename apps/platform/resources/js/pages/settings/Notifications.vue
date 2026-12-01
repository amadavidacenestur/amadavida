<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    index,
    settings,
    subscribe,
    unsubscribe,
} from '@/routes/notifications';
import { install } from '@/routes/platform-app';

const props = defineProps<{
    publicKey: string | null;
    subscribedDevices: string[];
    sessionDevice: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Notificaciones', href: index() },
            { title: 'Configurar notificaciones', href: settings() },
        ],
    },
});

const busy = ref(false);
const message = ref('');
const deviceHash = ref('');
const pushEnabled = computed(
    () =>
        props.sessionDevice ||
        props.subscribedDevices.includes(deviceHash.value),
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

onMounted(async () => {
    try {
        const registration = await browserSubscription();
        const subscription = await registration?.pushManager.getSubscription();
        if (subscription) await rememberDevice(subscription.endpoint);
    } catch {
        // A browser with push disabled has no active subscription to match.
    }
});

async function browserSubscription() {
    if (!('serviceWorker' in navigator)) return undefined;
    return navigator.serviceWorker.getRegistration();
}

async function enablePush() {
    if (!props.publicKey) return;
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

        const key = props.publicKey.replaceAll('-', '+').replaceAll('_', '/');
        const subscription =
            (await registration.pushManager.getSubscription()) ??
            (await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: Uint8Array.from(atob(key), (character) =>
                    character.charCodeAt(0),
                ),
            }));

        await rememberDevice(subscription.endpoint);
        const data = subscription.toJSON();
        router.visit(subscribe(), {
            data: { endpoint: subscription.endpoint, keys: data.keys ?? {} },
            preserveScroll: true,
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
</script>

<template>
    <Head title="Configurar notificaciones" />
    <section class="grid gap-5">
        <h1 class="text-xl font-semibold">Configurar notificaciones</h1>
        <div class="grid gap-2">
            <h2 class="font-medium">Solicitudes de primer contacto</h2>
            <p class="text-sm text-muted-foreground">
                Cada solicitud nueva aparece en tu bandeja de notificaciones.
            </p>
            <Badge variant="secondary">En la plataforma</Badge>
        </div>
        <div class="grid gap-3 border-t pt-5">
            <h2 class="font-medium">Avisos en este dispositivo</h2>
            <p class="text-sm text-muted-foreground">
                Recibe un aviso de Amada Vida en el dispositivo cuando llegue
                una notificación.
            </p>
            <p v-if="!publicKey" class="text-sm text-muted-foreground">
                Los avisos en el dispositivo están pendientes de configuración
                en este entorno.
            </p>
            <Button
                v-if="pushEnabled"
                type="button"
                variant="outline"
                class="min-h-11 w-full sm:w-fit"
                :disabled="busy"
                @click="disablePush"
                >Desactivar en este dispositivo</Button
            >
            <Button
                v-else-if="publicKey"
                type="button"
                class="min-h-11 w-full sm:w-fit"
                :disabled="busy"
                @click="enablePush"
                >Activar en este dispositivo</Button
            >
            <p v-if="message" role="alert" class="text-sm text-destructive">
                {{ message }}
            </p>
            <Link :href="install()" class="text-sm font-medium text-primary"
                >Ver opciones de instalación</Link
            >
        </div>
    </section>
</template>
