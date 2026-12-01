<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { createColumnHelper } from '@tanstack/vue-table';
import { h, ref, watch } from 'vue';
import DataTable from '@/components/DataTable.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { index, showReason } from '@/routes/intake';

type Intake = {
    id: number;
    name: string;
    email: string;
    whatsapp: string;
    received_at: string | null;
};

defineOptions({
    layout: { breadcrumbs: [{ title: 'Solicitudes', href: index() }] },
});
defineProps<{ requests: { data: Intake[] } }>();

const column = createColumnHelper<DataTableFeatures, Intake>();
const dateFormat = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'long',
    timeZone: 'UTC',
});
function receivedDate(timestamp: string) {
    return dateFormat.format(new Date(timestamp.slice(0, 10) + 'T00:00:00Z'));
}
const columnWidths = {
    name: '22%',
    email: '27%',
    whatsapp: '16%',
    received_at: '19%',
    actions: '16%',
};

const columns = column.columns([
    column.accessor('name', {
        header: 'Nombre',
        sortFn: 'text',
        enableHiding: false,
    }),
    column.accessor('email', {
        header: 'Correo',
        sortFn: 'text',
        cell: ({ row }) =>
            h(
                'a',
                { href: `mailto:${row.original.email}`, class: 'text-primary' },
                row.original.email,
            ),
    }),
    column.accessor('whatsapp', {
        header: 'WhatsApp',
        sortFn: 'text',
        cell: ({ row }) =>
            row.original.whatsapp.startsWith('+')
                ? h(
                      'a',
                      {
                          href: `https://wa.me/${row.original.whatsapp.slice(1)}`,
                          class: 'text-primary',
                      },
                      row.original.whatsapp,
                  )
                : row.original.whatsapp,
    }),
    column.accessor('received_at', {
        header: 'Recibida',
        filterFn: 'includesString',
        sortFn: 'alphanumeric',
        cell: ({ row }) => {
            const received = row.original.received_at;
            return received
                ? h('div', { class: 'grid gap-0.5' }, [
                      h(
                          'time',
                          { datetime: received.slice(0, 10) },
                          receivedDate(received),
                      ),
                      h(
                          'span',
                          { class: 'text-muted-foreground tabular-nums' },
                          received.slice(11),
                      ),
                  ])
                : '—';
        },
    }),
    column.display({ id: 'actions', header: 'Acciones', enableHiding: false }),
]);
const filters = [{ id: 'received_at', label: 'Fecha de recepción' }];

const selected = ref<Intake | null>(null);
const reason = ref('');
const error = ref(false);
watch(selected, async (request, _, onCleanup) => {
    reason.value = '';
    error.value = false;
    if (!request) return;

    const controller = new AbortController();
    onCleanup(() => controller.abort());
    try {
        const response = await fetch(showReason.url(request.id), {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
            cache: 'no-store',
        });
        if (!response.ok) throw new Error('Could not load intake reason');
        const result: { reason: string } = await response.json();
        if (!controller.signal.aborted) reason.value = result.reason;
    } catch {
        if (!controller.signal.aborted) error.value = true;
    }
});
</script>

<template>
    <section class="mx-auto grid w-full max-w-6xl gap-5 p-4 sm:p-6">
        <Head title="Solicitudes de primer contacto" />
        <h1 class="sr-only">Solicitudes de primer contacto</h1>
        <DataTable
            :data="requests.data"
            :columns="columns"
            :column-widths="columnWidths"
            :column-alignments="{ actions: 'right' }"
            :filters="filters"
            search-label="Buscar por nombre, correo o WhatsApp"
            empty-message="Todavía no hay solicitudes."
        >
            <template #actions="{ row }">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="h-auto min-h-8 max-w-full whitespace-normal"
                    :aria-label="`Ver motivo de ${row.name}`"
                    @click="selected = row"
                    >Ver motivo</Button
                >
            </template>
            <template #mobile="{ rows }">
                <ul>
                    <li
                        v-for="row in rows"
                        :key="row.id"
                        class="grid gap-4 text-sm wrap-anywhere"
                    >
                        <strong>{{ row.name }}</strong>
                        <dl class="grid gap-3 border-t pt-3">
                            <div v-if="row.received_at" class="grid gap-1">
                                <dt
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    Recibida
                                </dt>
                                <dd class="grid gap-0.5">
                                    <time
                                        :datetime="row.received_at.slice(0, 10)"
                                        >{{
                                            receivedDate(row.received_at)
                                        }}</time
                                    >
                                    <span
                                        class="text-muted-foreground tabular-nums"
                                        >{{ row.received_at.slice(11) }}</span
                                    >
                                </dd>
                            </div>
                            <div class="grid gap-1">
                                <dt
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    Correo
                                </dt>
                                <dd>
                                    <a
                                        class="text-primary"
                                        :href="`mailto:${row.email}`"
                                        >{{ row.email }}</a
                                    >
                                </dd>
                            </div>
                            <div class="grid gap-1">
                                <dt
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    WhatsApp
                                </dt>
                                <dd>
                                    <a
                                        v-if="row.whatsapp.startsWith('+')"
                                        class="text-primary"
                                        :href="`https://wa.me/${row.whatsapp.slice(1)}`"
                                        >{{ row.whatsapp }}</a
                                    >
                                    <span v-else>{{ row.whatsapp }}</span>
                                </dd>
                            </div>
                        </dl>
                        <div class="flex justify-end border-t pt-3">
                            <Button
                                type="button"
                                variant="outline"
                                class="min-h-11"
                                :aria-label="`Ver motivo de ${row.name}`"
                                @click="selected = row"
                                >Ver motivo</Button
                            >
                        </div>
                    </li>
                </ul>
            </template>
        </DataTable>
        <Dialog
            :open="selected !== null"
            @update:open="
                (open) => {
                    if (!open) selected = null;
                }
            "
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Motivo de consulta</DialogTitle>
                    <DialogDescription>{{ selected?.name }}</DialogDescription>
                </DialogHeader>
                <p v-if="error" role="alert">
                    No se pudo cargar el motivo. Cierra y vuelve a intentarlo.
                </p>
                <p v-else-if="reason" class="break-words whitespace-pre-wrap">
                    {{ reason }}
                </p>
                <p v-else role="status">Cargando motivo…</p>
            </DialogContent>
        </Dialog>
    </section>
</template>
