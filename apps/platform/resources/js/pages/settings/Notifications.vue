<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePushDevice } from '@/composables/usePushDevice';
import { settings, testPush } from '@/routes/notifications';
import { install } from '@/routes/platform-app';

const props = defineProps<{
    publicKey: string | null;
    subscribedDevices: string[];
    hasInbox: boolean;
    pushTestStatus?: string | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Configurar notificaciones', href: settings() }],
    },
});

const { busy, ready, message, pushEnabled, enablePush, disablePush } =
    usePushDevice(() => props);
const localTestStatus = ref('');
const testingLocally = ref(false);

async function testLocally() {
    testingLocally.value = true;
    try {
        const worker = await navigator.serviceWorker.getRegistration();
        if (!worker?.active || Notification.permission !== 'granted') {
            localTestStatus.value =
                'Activa el permiso de notificaciones en este navegador.';
            return;
        }
        await worker.showNotification('Amada Vida', {
            body: 'Prueba local de este navegador.',
            icon: '/brand/pwa-192.png',
            tag: 'amada-vida-local-test',
            data: { test: true },
        });
        localTestStatus.value =
            'El navegador aceptó el aviso local. Si no ves un banner, revisa el centro de notificaciones del sistema.';
    } catch {
        localTestStatus.value = 'El navegador no pudo mostrar el aviso local.';
    } finally {
        testingLocally.value = false;
    }
}
</script>

<template>
    <Head title="Configurar notificaciones" />
    <section class="grid gap-5">
        <h1 class="text-xl font-semibold">Configurar notificaciones</h1>
        <div v-if="hasInbox" class="grid gap-2">
            <h2 class="font-medium">Bandeja de notificaciones</h2>
            <p class="text-sm text-muted-foreground">
                Consulta los avisos de tu cuenta en la bandeja de
                notificaciones.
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
                v-else-if="ready && publicKey"
                type="button"
                class="min-h-11 w-full sm:w-fit"
                :disabled="busy"
                @click="enablePush"
                >Activar en este dispositivo</Button
            >
            <Form
                v-if="pushEnabled && publicKey"
                v-bind="testPush.form()"
                :options="{ preserveScroll: true }"
                v-slot="{ processing, errors }"
                class="grid gap-2"
            >
                <Button
                    type="submit"
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                    :disabled="busy || processing"
                >
                    Enviar notificación de prueba
                </Button>
                <p
                    v-if="errors.pushTest"
                    role="alert"
                    class="text-sm text-destructive"
                >
                    {{ errors.pushTest }}
                </p>
                <p
                    v-else-if="pushTestStatus"
                    role="status"
                    class="text-sm text-muted-foreground"
                >
                    {{ pushTestStatus }}
                </p>
            </Form>
            <div v-if="pushEnabled" class="grid gap-2">
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 w-full sm:w-fit"
                    :disabled="testingLocally"
                    @click="testLocally"
                >
                    Probar aviso local
                </Button>
                <p
                    v-if="localTestStatus"
                    role="status"
                    class="text-sm text-muted-foreground"
                >
                    {{ localTestStatus }}
                </p>
            </div>
            <p v-if="message" role="alert" class="text-sm text-destructive">
                {{ message }}
            </p>
            <Link :href="install()" class="text-sm font-medium text-primary"
                >Ver opciones de instalación</Link
            >
        </div>
    </section>
</template>
