<script setup lang="ts">
defineProps<{ url: string; isPdf: boolean }>();
</script>

<template>
    <figure class="grid gap-2">
        <iframe
            v-if="isPdf"
            :src="url"
            title="Vista previa del comprobante PDF"
            class="h-[min(55svh,32rem)] w-full rounded-md border bg-background"
        />
        <img
            v-else
            :src="url"
            alt="Comprobante de la transferencia"
            class="max-h-[55svh] w-full rounded-md border bg-background object-contain"
        />
        <figcaption class="text-sm">
            <a
                :href="url"
                target="_blank"
                rel="noopener"
                class="font-medium text-primary hover:text-primary/80"
            >
                Abrir comprobante en otra pestaña
            </a>
        </figcaption>
    </figure>
</template>
