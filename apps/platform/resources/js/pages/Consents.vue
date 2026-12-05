<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { FileText } from '@lucide/vue';
import { h, ref, watch } from 'vue';
import { createColumnHelper } from '@tanstack/vue-table';
import DataTable from '@/components/DataTable.vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import ConsentDeliverySheet from '@/components/ConsentDeliverySheet.vue';
import ConsentSignedSheet from '@/components/ConsentSignedSheet.vue';
import ConsentDocumentActions from '@/components/ConsentDocumentActions.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet } from '@/components/ui/sheet';
import {
    consentStatus,
    consentStatusClass,
    describeConsentTimestamp,
} from '@/lib/consentPresentation';
import { index, show, store } from '@/routes/consents';

type Consent = {
    id: number;
    patient: string;
    template: 'adult' | 'child-adolescent';
    version: string;
    signatureType: 'electronic' | 'handwritten' | null;
    signers: string | null;
    submittedAt: string | null;
    reviewedAt: string | null;
};

const props = defineProps<{
    professional: boolean;
    openAssignment: boolean;
    clients: { id: number; name: string }[];
    consents: Consent[];
}>();

defineOptions({
    layout: (props: { professional: boolean; clients: { id: number }[] }) => ({
        breadcrumbs: [{ title: 'Consentimientos', href: index() }],
        actionLink:
            props.professional && props.clients.length
                ? {
                      title: 'Asignar formulario',
                      href: index({ query: { assign: 1 } }),
                      showMobileLabel: true,
                  }
                : null,
    }),
});

const labels = { adult: 'Adultos', 'child-adolescent': 'Infantojuvenil' };
const column = createColumnHelper<DataTableFeatures, Consent>();
const status = consentStatus;
const columns = column.columns([
    column.accessor('patient', {
        header: 'Paciente',
        sortFn: 'text',
        enableHiding: false,
    }),
    column.accessor((row) => `${labels[row.template]} ${row.version}`, {
        id: 'template',
        header: 'Formulario',
        sortFn: 'text',
        cell: ({ row }) =>
            h('div', { class: 'grid gap-0.5' }, [
                h('span', labels[row.original.template]),
                h(
                    'span',
                    { class: 'text-xs text-muted-foreground' },
                    row.original.version,
                ),
            ]),
    }),
    column.accessor(status, {
        id: 'status',
        header: 'Estado',
        filterFn: 'equalsString',
        cell: ({ row }) =>
            h(
                Badge,
                {
                    variant: 'outline',
                    class: [
                        'align-top whitespace-normal',
                        consentStatusClass(row.original),
                    ],
                },
                () => status(row.original),
            ),
    }),
    column.accessor('submittedAt', {
        header: 'Fecha de entrega',
        sortFn: 'text',
        cell: ({ row }) => {
            const timestamp = row.original.submittedAt;
            if (!timestamp) return '—';

            const { day, time } = describeConsentTimestamp(timestamp);
            return h('time', { datetime: timestamp, class: 'grid gap-0.5' }, [
                h('span', day),
                h(
                    'span',
                    { class: 'text-xs text-muted-foreground tabular-nums' },
                    time,
                ),
            ]);
        },
    }),
    column.display({ id: 'actions', header: 'Acciones', enableHiding: false }),
]);
const columnWidths = {
    patient: '28%',
    template: '20%',
    status: '20%',
    submittedAt: '22%',
    actions: '10%',
};
const filters = [
    {
        id: 'status',
        label: 'Estado',
        mobileChips: true,
        options: ['Pendiente de entrega', 'Entregado', 'Revisado'].map(
            (label) => ({
                label,
                value: label,
            }),
        ),
    },
];
const assignmentOpen = ref(props.openAssignment);
watch(
    () => props.openAssignment,
    (open) => {
        assignmentOpen.value = open;
    },
);

function changeAssignmentOpen(open: boolean) {
    assignmentOpen.value = open;
    if (!open && props.openAssignment) {
        router.replace({
            url: index.url(),
            props: (page) => ({ ...page, openAssignment: false }),
            preserveState: true,
            preserveScroll: true,
        });
    }
}
const uploadOpen = ref(false);
const signedOpen = ref(false);
const selected = ref<Consent | null>(null);
const assignment = useForm({
    client_id: '',
    template: 'adult',
    patient_name: '',
    representative_confirmed: false,
});
function assign() {
    assignment.post(store.url(), {
        onSuccess: () => {
            assignmentOpen.value = false;
            assignment.reset();
        },
    });
}

function openUpload(consent: Consent) {
    selected.value = consent;
    uploadOpen.value = true;
}
function openSigned(consent: Consent) {
    selected.value = consent;
    signedOpen.value = true;
}
</script>

<template>
    <Head title="Consentimientos" />
    <section class="grid w-full min-w-0 gap-5 p-4 sm:p-6">
        <DataTable
            :data="consents"
            :columns="columns"
            :column-widths="columnWidths"
            :row-href="(row) => show.url(row.id)"
            :column-alignments="{ actions: 'right' }"
            :filters="filters"
            search-label="Buscar consentimientos"
            empty-message="Todavía no hay consentimientos asignados."
        >
            <template #actions="{ row }">
                <ConsentDocumentActions
                    :delivered="Boolean(row.submittedAt)"
                    :professional="professional"
                    @upload="openUpload(row)"
                    @preview="openSigned(row)"
                />
            </template>
            <template #mobile="{ rows }">
                <ul>
                    <MobileTableRow
                        v-for="row in rows"
                        :key="row.id"
                        :href="show.url(row.id)"
                        :title="row.patient"
                        :status="status(row)"
                        :status-class="consentStatusClass(row)"
                        :compact-status="
                            row.submittedAt ? undefined : 'Pendiente'
                        "
                        :subtitle="`${labels[row.template]} · ${row.version}`"
                        :metadata="
                            row.submittedAt
                                ? Object.values(
                                      describeConsentTimestamp(row.submittedAt),
                                  ).join(' · ')
                                : undefined
                        "
                    >
                        <template #icon>
                            <span
                                class="grid size-7 place-items-center rounded-full bg-accent text-primary"
                                ><FileText class="size-3.5" aria-hidden="true"
                            /></span>
                        </template>
                    </MobileTableRow>
                </ul>
            </template>
        </DataTable>
    </section>

    <Sheet :open="assignmentOpen" @update:open="changeAssignmentOpen">
        <PaymentSheetContent
            title="Asignar consentimiento"
            description="Selecciona la cuenta que recibirá el formulario oficial."
        >
            <form
                novalidate
                class="grid content-start gap-4"
                @submit.prevent="assign"
            >
                <div class="grid gap-2">
                    <Label for="consent-client">Cuenta destinataria</Label>
                    <select
                        id="consent-client"
                        v-model="assignment.client_id"
                        class="min-h-11 rounded-md border border-input bg-background px-3"
                    >
                        <option value="" disabled>Seleccionar cuenta</option>
                        <option
                            v-for="client in clients"
                            :key="client.id"
                            :value="String(client.id)"
                        >
                            {{ client.name }}
                        </option>
                    </select>
                    <InputError :message="assignment.errors.client_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="consent-template">Formulario</Label>
                    <select
                        id="consent-template"
                        v-model="assignment.template"
                        class="min-h-11 rounded-md border border-input bg-background px-3"
                    >
                        <option value="adult">Adultos</option>
                        <option value="child-adolescent">Infantojuvenil</option>
                    </select>
                    <InputError :message="assignment.errors.template" />
                </div>
                <template v-if="assignment.template === 'child-adolescent'">
                    <div class="grid gap-2">
                        <Label for="consent-patient">Nombre del menor</Label>
                        <Input
                            id="consent-patient"
                            v-model="assignment.patient_name"
                            maxlength="180"
                        />
                        <InputError :message="assignment.errors.patient_name" />
                    </div>
                    <label class="flex items-start gap-2 text-sm">
                        <input
                            v-model="assignment.representative_confirmed"
                            type="checkbox"
                            class="mt-1 accent-primary"
                        />
                        Confirmo que esta cuenta está autorizada para
                        representar al menor.
                    </label>
                    <InputError
                        :message="assignment.errors.representative_confirmed"
                    />
                </template>
                <Button
                    type="submit"
                    class="min-h-11"
                    :disabled="assignment.processing"
                    >Confirmar asignación</Button
                >
            </form>
        </PaymentSheetContent>
    </Sheet>

    <ConsentDeliverySheet
        v-if="uploadOpen && selected"
        v-model:open="uploadOpen"
        :selected="selected"
    />
    <ConsentSignedSheet
        v-if="signedOpen && selected"
        v-model:open="signedOpen"
        :consent-id="selected.id"
        :can-manage="professional"
        :reviewed="Boolean(selected.reviewedAt)"
    />
</template>
