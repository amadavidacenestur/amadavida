<script setup lang="ts">
import PdfDocumentViewer from '@/components/PdfDocumentViewer.vue';

defineProps<{ url: string; isPdf: boolean }>();
</script>

<template>
    <figure class="grid gap-2">
        <PdfDocumentViewer
            v-if="isPdf"
            :url="url"
            label="Comprobante de la transferencia"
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
