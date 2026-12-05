<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { FileText } from '@lucide/vue';
import { h, ref, watch } from 'vue';
import { createColumnHelper } from '@tanstack/vue-table';
import DataTable from '@/components/DataTable.vue';
import MobileTableRow from '@/components/MobileTableRow.vue';
import ConsentDeliverySheet from '@/components/ConsentDeliverySheet.vue';
import ConsentDocumentActions from '@/components/ConsentDocumentActions.vue';
import type { DataTableFeatures } from '@/components/dataTableFeatures';
import InputError from '@/components/InputError.vue';
import PaymentSheetContent from '@/components/PaymentSheetContent.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Sheet } from '@/components/ui/sheet';
import { index, show, store } from '@/routes/consents';

type Consent = {
    id: number;
    patient: string;
    template: 'adult' | 'child-adolescent';
    version: string;
    signatureType: 'electronic' | 'handwritten' | null;
    signers: string | null;
    submittedAt: string | null;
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
const dateFormat = new Intl.DateTimeFormat('es-EC', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'America/Guayaquil',
});
const column = createColumnHelper<DataTableFeatures, Consent>();
const status = (consent: Consent) =>
    consent.submittedAt ? 'Entregado' : 'Pendiente de entrega';
const columns = column.columns([
    column.accessor('patient', {
        header: 'Paciente',
        sortFn: 'text',
        enableHiding: false,
    }),
    column.accessor((row) => labels[row.template], {
        id: 'template',
        header: 'Formulario',
        sortFn: 'text',
    }),
    column.accessor('version', { header: 'Versión' }),
    column.accessor(status, {
        id: 'status',
        header: 'Estado',
        filterFn: 'equalsString',
        cell: ({ row }) =>
            h(
                Badge,
                { variant: 'outline', class: 'align-top whitespace-normal' },
                () => status(row.original),
            ),
    }),
    column.accessor('submittedAt', {
        header: 'Fecha de entrega',
        sortFn: 'text',
        cell: ({ row }) =>
            row.original.submittedAt
                ? dateFormat.format(new Date(row.original.submittedAt))
                : '—',
    }),
    column.display({ id: 'actions', header: 'Acciones', enableHiding: false }),
]);
const columnWidths = {
    patient: '19%',
    template: '14%',
    version: '8%',
    status: '18%',
    submittedAt: '17%',
    actions: '24%',
};
const filters = [
    {
        id: 'status',
        label: 'Estado',
        mobileChips: true,
        options: ['Pendiente de entrega', 'Entregado'].map((label) => ({
            label,
            value: label,
        })),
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
                    :id="row.id"
                    :delivered="Boolean(row.submittedAt)"
                    :professional="professional"
                    icons-only
                    @upload="openUpload(row)"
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
                        :compact-status="
                            row.submittedAt ? undefined : 'Pendiente'
                        "
                        :subtitle="`${labels[row.template]} · ${row.version}`"
                        :metadata="
                            row.submittedAt
                                ? dateFormat.format(new Date(row.submittedAt))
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
</template>
