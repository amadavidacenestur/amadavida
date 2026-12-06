<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { ChevronLeft, ChevronRight, Minus, Plus } from '@lucide/vue';
import type { PDFDocumentProxy } from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/legacy/build/pdf.worker.min.mjs?url';
import { ref, shallowRef, watch } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    url: string;
    label: string;
    downloadable?: boolean;
}>();
const frame = ref<HTMLElement | null>(null);
const canvas = ref<HTMLCanvasElement | null>(null);
const { width } = useElementSize(frame);
const pdf = shallowRef<PDFDocumentProxy | null>(null);
const page = ref(1);
const zoom = ref(1);
const error = ref('');
const loading = ref(true);

watch(
    () => props.url,
    async (url, _, onCleanup) => {
        if (typeof window === 'undefined') return;
        let disposed = false;
        onCleanup(() => {
            disposed = true;
        });
        pdf.value = null;
        page.value = 1;
        zoom.value = 1;
        error.value = '';
        loading.value = true;

        try {
            const { getDocument, GlobalWorkerOptions } =
                await import('pdfjs-dist/legacy/build/pdf.mjs');
            if (disposed) return;
            GlobalWorkerOptions.workerSrc = workerUrl;
            const task = getDocument({ url });
            onCleanup(() => {
                void task.destroy().catch(() => undefined);
            });
            const document = await task.promise;
            if (!disposed) pdf.value = document;
        } catch {
            if (!disposed)
                error.value = props.downloadable
                    ? 'No fue posible mostrar el PDF. Puedes descargarlo para abrirlo en otro visor.'
                    : 'No fue posible mostrar el PDF.';
        } finally {
            if (!disposed) loading.value = false;
        }
    },
    { immediate: true },
);

watch(
    [pdf, page, zoom, width, canvas],
    async ([document, number, scale, availableWidth, target], _, onCleanup) => {
        if (!document || !target || availableWidth <= 0) return;
        let disposed = false;
        onCleanup(() => {
            disposed = true;
        });

        try {
            const sheet = await document.getPage(number);
            if (disposed) return;
            const natural = sheet.getViewport({ scale: 1 });
            const viewport = sheet.getViewport({
                scale: (availableWidth / natural.width) * scale,
            });
            // Keep the render buffer within typical mobile canvas limits.
            const density = Math.min(
                window.devicePixelRatio || 1,
                2,
                4096 / viewport.width,
                4096 / viewport.height,
                Math.sqrt(16_000_000 / (viewport.width * viewport.height)),
            );
            target.width = Math.ceil(viewport.width * density);
            target.height = Math.ceil(viewport.height * density);
            target.style.width = `${viewport.width}px`;
            target.style.height = `${viewport.height}px`;

            const draw = sheet.render({
                canvas: target,
                viewport,
                transform:
                    density !== 1 ? [density, 0, 0, density, 0, 0] : undefined,
            });
            onCleanup(() => draw.cancel());
            await draw.promise;
            if (!disposed) error.value = '';
        } catch {
            if (!disposed)
                error.value = props.downloadable
                    ? 'No se pudo mostrar esta página. Puedes descargar el PDF.'
                    : 'No se pudo mostrar esta página del PDF.';
        }
    },
    { flush: 'post' },
);
</script>

<template>
    <section
        :aria-label="label"
        class="grid w-full max-w-full min-w-0 shrink-0 grid-cols-[minmax(0,1fr)] gap-2"
    >
        <div
            v-if="pdf"
            class="order-last flex flex-wrap items-center justify-between gap-2 md:order-none"
        >
            <div class="flex items-center gap-1">
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label="Página anterior"
                    :disabled="page <= 1"
                    @click="page--"
                    ><ChevronLeft aria-hidden="true"
                /></Button>
                <span aria-live="polite" class="px-1 text-xs tabular-nums"
                    >{{ page }} de {{ pdf.numPages }}</span
                >
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label="Página siguiente"
                    :disabled="page >= pdf.numPages"
                    @click="page++"
                    ><ChevronRight aria-hidden="true"
                /></Button>
            </div>
            <div class="flex items-center gap-1">
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label="Alejar"
                    :disabled="zoom <= 1"
                    @click="zoom -= 0.25"
                    ><Minus aria-hidden="true"
                /></Button>
                <span aria-live="polite" class="px-1 text-xs tabular-nums"
                    >{{ Math.round(zoom * 100) }} %</span
                >
                <Button
                    type="button"
                    variant="outline"
                    size="icon"
                    aria-label="Acercar"
                    :disabled="zoom >= 2.5"
                    @click="zoom += 0.25"
                    ><Plus aria-hidden="true"
                /></Button>
            </div>
        </div>
        <p v-if="loading" role="status" class="text-sm text-muted-foreground">
            Cargando documento…
        </p>
        <p v-if="error" role="alert" class="text-sm text-destructive">
            {{ error }}
        </p>
        <div
            v-if="pdf"
            class="w-full min-w-0 overflow-hidden rounded-md border bg-muted p-1"
        >
            <div
                ref="frame"
                tabindex="0"
                aria-label="Página del PDF, área desplazable"
                class="h-[min(55dvh,36rem)] w-full min-w-0 overflow-auto overscroll-contain [contain:inline-size] focus-visible:outline-ring"
            >
                <canvas
                    ref="canvas"
                    class="block max-w-none"
                    role="img"
                    :aria-label="`Página ${page} · ${label}`"
                ></canvas>
            </div>
        </div>
    </section>
</template>
