<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { appInstalled, installApp, installPrompt } from '@/lib/appInstallation';
import { install } from '@/routes/platform-app';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Instalar aplicación', href: install() }],
    },
});
</script>

<template>
    <Head title="Instalar aplicación" />
    <section class="grid gap-4">
        <h1 class="text-xl font-semibold">Instalar Amada Vida</h1>
        <p
            v-if="appInstalled"
            role="status"
            class="text-sm text-muted-foreground"
        >
            Amada Vida está instalada en este dispositivo.
        </p>
        <template v-else>
            <p class="text-sm text-muted-foreground">
                Abre la plataforma desde la pantalla de inicio de tu
                dispositivo.
            </p>
            <Button
                v-if="installPrompt"
                type="button"
                class="min-h-11 w-full sm:w-fit"
                @click="installApp"
            >
                <Download aria-hidden="true" />
                Instalar aplicación
            </Button>
            <div v-else class="grid gap-2 text-sm">
                <p>
                    En iPhone o iPad, abre el menú <strong>Compartir</strong> en
                    Safari y elige <strong>Agregar a inicio</strong>.
                </p>
                <p>
                    En otros dispositivos, busca
                    <strong>Instalar aplicación</strong> o
                    <strong>Agregar a la pantalla de inicio</strong> en el menú
                    del navegador.
                </p>
            </div>
        </template>
    </section>
</template>
