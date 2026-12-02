<script setup lang="ts">
import { CalendarDays, CalendarPlus, Receipt } from '@lucide/vue';
import { Head, Link } from '@inertiajs/vue3';
import { createColumnHelper } from '@tanstack/vue-table';
import { h, ref } from 'vue';
import AppointmentPaymentSheet from '@/components/AppointmentPaymentSheet.vue';
import IntakeStatusBadge from '@/components/IntakeStatusBadge.vue';
import DataTable from '@/components/DataTable.vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { internalAppointments, showInternalAppointment } from '@/routes/agenda';
import { intakeStatus, type IntakeInterview } from '@/types/intake';
import { index, show } from '@/routes/intake';

type Intake = {
    id: number;
    name: string;
    email: string;
    whatsapp: string;
    received_at: string | null;
    interview: IntakeInterview | null;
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
    name: '18%',
    email: '24%',
    whatsapp: '15%',
    received_at: '16%',
    status: '16%',
    actions: '11%',
};

const columns = column.columns([
    column.accessor('name', {
        header: 'Nombre',
        sortFn: 'text',
        enableHiding: false,
        cell: ({ row }) =>
            h(
                Link,
                {
                    href: show.url(row.original.id),
                    class: 'text-primary hover:text-primary/80',
                },
                () => row.original.name,
            ),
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
    column.accessor((row) => intakeStatus(row.interview), {
        id: 'status',
        header: 'Estado',
        filterFn: 'equalsString',
        sortFn: 'text',
        cell: ({ row }) =>
            h(IntakeStatusBadge, {
                interview: row.original.interview,
                inline: true,
            }),
    }),
    column.display({ id: 'actions', header: 'Acciones', enableHiding: false }),
]);
const filters = [
    { id: 'received_at', label: 'Fecha de recepción' },
    {
        id: 'status',
        label: 'Estado',
        mobileChips: true,
        options: ['Sin gestionar', 'Pendiente de pago', 'Agendado'].map(
            (label) => ({ value: label, label }),
        ),
    },
];
const selectedInterview = ref<IntakeInterview | null>(null);
const paymentOpen = ref(false);

function openPayment(interview: IntakeInterview) {
    selectedInterview.value = interview;
    paymentOpen.value = true;
}
</script>

<template>
    <section class="grid w-full min-w-0 gap-5 p-4 sm:p-6">
        <Head title="Solicitudes de primer contacto" />
        <h1 class="sr-only">Solicitudes de primer contacto</h1>
        <DataTable
            :data="requests.data"
            :row-href="(row) => show.url(row.id)"
            :columns="columns"
            :column-widths="columnWidths"
            :column-alignments="{ actions: 'right' }"
            :filters="filters"
            search-label="Buscar por nombre, correo o WhatsApp"
            empty-message="Todavía no hay solicitudes."
        >
            <template #actions="{ row }">
                <TooltipProvider>
                    <div class="flex flex-wrap justify-end gap-1">
                        <Tooltip>
                            <TooltipTrigger as-child>
                                <Button as-child variant="outline" size="icon">
                                    <Link
                                        :href="
                                            row.interview
                                                ? showInternalAppointment.url(
                                                      row.interview.id,
                                                  )
                                                : internalAppointments.url({
                                                      query: {
                                                          request: 1,
                                                          intake_request_id:
                                                              row.id,
                                                      },
                                                  })
                                        "
                                        :aria-label="`${row.interview ? 'Ver entrevista' : 'Agendar entrevista'} de ${row.name}`"
                                    >
                                        <CalendarDays
                                            v-if="row.interview"
                                            aria-hidden="true"
                                        />
                                        <CalendarPlus
                                            v-else
                                            aria-hidden="true"
                                        />
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                {{
                                    row.interview
                                        ? 'Ver entrevista'
                                        : 'Agendar entrevista'
                                }}
                            </TooltipContent>
                        </Tooltip>
                        <Tooltip v-if="row.interview?.status === 'held'">
                            <TooltipTrigger as-child>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    :aria-label="`${row.interview.receipt ? 'Confirmar pago' : 'Registrar pago'} de la entrevista de ${row.name}`"
                                    @click="openPayment(row.interview)"
                                >
                                    <Receipt aria-hidden="true" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                {{
                                    row.interview.receipt
                                        ? 'Confirmar pago'
                                        : 'Registrar pago'
                                }}
                            </TooltipContent>
                        </Tooltip>
                    </div>
                </TooltipProvider>
            </template>
            <template #mobile="{ rows }">
                <ul>
                    <MobileTableRow
                        v-for="row in rows"
                        :key="row.id"
                        :href="show.url(row.id)"
                        :title="row.name"
                        :status="intakeStatus(row.interview)"
                        :subtitle="row.email"
                        :metadata="
                            row.received_at
                                ? receivedDate(row.received_at)
                                : undefined
                        "
                    >
                        <template #icon>
                            <IntakeStatusBadge
                                :interview="row.interview"
                                icon-only
                            />
                        </template>
                    </MobileTableRow>
                </ul>
            </template>
        </DataTable>
        <AppointmentPaymentSheet
            v-if="selectedInterview"
            :key="selectedInterview.id"
            v-model:open="paymentOpen"
            :appointment-id="selectedInterview.id"
            :verifying="Boolean(selectedInterview.receipt)"
            :receipt="selectedInterview.receipt"
            from="intake-list"
            can-confirm
        />
    </section>
</template>
