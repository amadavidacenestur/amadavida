<script setup lang="ts">
import {
    CalendarDays,
    CalendarPlus,
    Mail,
    MessageCircle,
    Receipt,
    UserPlus,
} from '@lucide/vue';
import { Head, Link } from '@inertiajs/vue3';
import { createColumnHelper } from '@tanstack/vue-table';
import { h, ref } from 'vue';
import AppointmentPaymentSheet from '@/components/AppointmentPaymentSheet.vue';
import IntakeStatusBadge from '@/components/IntakeStatusBadge.vue';
import CreateIntakeClientConfirmation from '@/components/CreateIntakeClientConfirmation.vue';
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
import {
    canCreateIntakeClient,
    intakeStatus,
    intakeStatuses,
    type IntakeInterview,
} from '@/types/intake';
import { describeCompactDate } from '@/lib/localDate';
import { index, show } from '@/routes/intake';

type Intake = {
    id: number;
    name: string;
    email: string;
    whatsapp: string;
    received_at: string | null;
    discarded: boolean;
    interview: IntakeInterview | null;
};

defineOptions({
    layout: { breadcrumbs: [{ title: 'Solicitudes', href: index() }] },
});
defineProps<{ requests: { data: Intake[] } }>();

const column = createColumnHelper<DataTableFeatures, Intake>();
const columnWidths = {
    name: '20%',
    contact: '25%',
    received_at: '17%',
    status: '15%',
    actions: '23%',
};

const columns = column.columns([
    column.accessor('name', {
        header: 'Nombre',
        sortFn: 'text',
        enableHiding: false,
    }),
    column.accessor((row) => `${row.email} ${row.whatsapp}`, {
        id: 'contact',
        header: 'Contacto',
        sortFn: 'text',
        cell: ({ row }) => {
            const { email, whatsapp } = row.original;
            return h('div', { class: 'grid gap-0.5' }, [
                h('span', email),
                h('span', whatsapp),
            ]);
        },
    }),
    column.accessor('received_at', {
        header: 'Recibida',
        filterFn: 'includesString',
        sortFn: 'alphanumeric',
        cell: ({ row }) => {
            const received = row.original.received_at;
            return received
                ? h(
                      'time',
                      { datetime: received },
                      describeCompactDate(received.slice(0, 10)),
                  )
                : '—';
        },
    }),
    column.accessor((row) => intakeStatus(row.interview, row.discarded), {
        id: 'status',
        header: 'Estado',
        filterFn: 'equalsString',
        sortFn: 'text',
        cell: ({ row }) =>
            h(IntakeStatusBadge, {
                interview: row.original.interview,
                discarded: row.original.discarded,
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
        options: intakeStatuses.map((label) => ({ value: label, label })),
    },
];
const selectedInterview = ref<IntakeInterview | null>(null);
const paymentOpen = ref(false);

function openPayment(interview: IntakeInterview) {
    selectedInterview.value = interview;
    paymentOpen.value = true;
}
const selectedProfile = ref<Intake | null>(null);
const profileOpen = ref(false);

function openProfileConfirmation(intake: Intake) {
    selectedProfile.value = intake;
    profileOpen.value = true;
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
                        <Tooltip v-if="/^\+[1-9]\d+$/.test(row.whatsapp)">
                            <TooltipTrigger as-child>
                                <Button as-child variant="outline" size="icon">
                                    <a
                                        :href="`https://wa.me/${row.whatsapp.slice(1)}`"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        :aria-label="`Contactar a ${row.name} por WhatsApp`"
                                        @click.stop
                                    >
                                        <MessageCircle aria-hidden="true" />
                                    </a>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent
                                >Contactar por WhatsApp</TooltipContent
                            >
                        </Tooltip>
                        <Tooltip v-if="row.email">
                            <TooltipTrigger as-child>
                                <Button as-child variant="outline" size="icon">
                                    <a
                                        :href="`mailto:${row.email}`"
                                        :aria-label="`Enviar correo a ${row.name}`"
                                        @click.stop
                                    >
                                        <Mail aria-hidden="true" />
                                    </a>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Enviar correo</TooltipContent>
                        </Tooltip>
                        <Tooltip v-if="row.interview || !row.discarded">
                            <TooltipTrigger as-child>
                                <Button as-child variant="outline" size="icon">
                                    <Link
                                        :href="
                                            row.interview
                                                ? showInternalAppointment.url(
                                                      row.interview.id,
                                                      {
                                                          query: {
                                                              from: 'intake-list',
                                                          },
                                                      },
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
                        <Tooltip
                            v-if="
                                !row.discarded &&
                                row.interview?.status === 'held'
                            "
                        >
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
                        <Tooltip
                            v-if="
                                canCreateIntakeClient(
                                    row.interview,
                                    row.discarded,
                                )
                            "
                        >
                            <TooltipTrigger as-child>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon"
                                    :aria-label="`Crear cuenta para ${row.name}`"
                                    @click="openProfileConfirmation(row)"
                                >
                                    <UserPlus aria-hidden="true" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>Crear cuenta</TooltipContent>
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
                        :status="intakeStatus(row.interview, row.discarded)"
                        :subtitle="`${row.email} · ${row.whatsapp}`"
                        :metadata="
                            row.received_at
                                ? describeCompactDate(
                                      row.received_at.slice(0, 10),
                                  )
                                : undefined
                        "
                    >
                        <template #icon>
                            <IntakeStatusBadge
                                :interview="row.interview"
                                :discarded="row.discarded"
                                icon-only
                            />
                        </template>
                    </MobileTableRow>
                </ul>
            </template>
        </DataTable>
        <CreateIntakeClientConfirmation
            v-if="selectedProfile"
            :key="selectedProfile.id"
            v-model:open="profileOpen"
            :intake="selectedProfile"
            from-list
        />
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
